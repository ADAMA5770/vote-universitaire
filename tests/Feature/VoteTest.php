<?php

namespace Tests\Feature;

use App\Models\Candidat;
use App\Models\Election;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class VoteTest extends TestCase
{
    use RefreshDatabase;

    private function election(string $statut = 'active'): Election
    {
        return Election::create([
            'titre' => 'Élection test', 'description' => 'Test', 'statut' => $statut,
            'date_debut' => now()->subDay(), 'date_fin' => now()->addDay(),
        ]);
    }

    private function candidat(Election $election, string $nom = 'Ndiaye'): Candidat
    {
        return Candidat::create([
            'election_id' => $election->id, 'nom' => $nom, 'prenom' => 'Awa', 'programme' => 'Test',
        ]);
    }

    private function utilisateur(string $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user;
    }

    public function test_un_etudiant_vote_une_seule_fois(): void
    {
        $election = $this->election();
        $candidat = $this->candidat($election);
        $etudiant = $this->utilisateur('etudiant');

        $url = route('elections.voter', $election);
        $this->actingAs($etudiant)->post($url, ['candidat_id' => $candidat->id])->assertSessionHas('success');
        $this->actingAs($etudiant)->post($url, ['candidat_id' => $candidat->id])->assertSessionHas('error');

        $this->assertSame(1, DB::table('votes')->count());
    }

    public function test_un_administrateur_ne_vote_pas(): void
    {
        $election = $this->election();
        $candidat = $this->candidat($election);

        $this->actingAs($this->utilisateur('admin'))
            ->post(route('elections.voter', $election), ['candidat_id' => $candidat->id])
            ->assertSessionHas('error');

        $this->assertSame(0, DB::table('votes')->count());
    }

    public function test_une_election_terminee_refuse_les_votes(): void
    {
        $election = $this->election('terminee');
        $candidat = $this->candidat($election);

        $this->actingAs($this->utilisateur('etudiant'))
            ->post(route('elections.voter', $election), ['candidat_id' => $candidat->id])
            ->assertSessionHas('error');

        $this->assertSame(0, DB::table('votes')->count());
    }

    public function test_le_candidat_doit_appartenir_a_l_election(): void
    {
        $autreCandidat = $this->candidat($this->election());

        $this->actingAs($this->utilisateur('etudiant'))
            ->post(route('elections.voter', $this->election()), ['candidat_id' => $autreCandidat->id])
            ->assertNotFound();
    }

    public function test_le_journal_ne_revele_pas_le_choix(): void
    {
        $election = $this->election();
        $candidat = $this->candidat($election, 'NomSecret');

        $this->actingAs($this->utilisateur('etudiant'))
            ->post(route('elections.voter', $election), ['candidat_id' => $candidat->id]);

        $details = DB::table('logs_activite')->where('action', 'vote')->value('details');
        $this->assertStringContainsString('Élection test', $details);
        $this->assertStringNotContainsString('NomSecret', $details);
    }

    public function test_un_etudiant_n_entre_pas_dans_l_administration(): void
    {
        $reponse = $this->actingAs($this->utilisateur('etudiant'))->get(route('admin.dashboard'));

        $this->assertContains($reponse->status(), [302, 403]);
    }
}
