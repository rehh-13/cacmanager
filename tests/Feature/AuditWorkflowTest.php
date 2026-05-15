<?php

namespace Tests\Feature;

use App\Models\Audit;
use App\Models\Besoin;
use App\Models\EntrepriseCac;
use App\Models\EquipeCac;
use App\Models\Evidence;
use App\Models\Filiale;
use App\Models\Pays;
use App\Models\PeriodeAudit;
use App\Models\RapportAudit;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuditWorkflowTest extends TestCase
{
    use RefreshDatabase;

    // ─── Fixtures ──────────────────────────────────────
    protected User $admin;
    protected User $gestionnaire;
    protected User $auditeur;
    protected User $itFiliale;
    protected User $cac;
    protected Pays $pays;
    protected Filiale $filiale;
    protected EntrepriseCac $cabinet;
    protected PeriodeAudit $periode;
    protected EquipeCac $equipe;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesPermissionsSeeder::class);

        Storage::fake('evidences');
        Notification::fake();

        $this->pays     = Pays::create(['libelle' => 'Côte d\'Ivoire', 'code_iso' => 'CIV', 'statut' => 'actif']);
        $this->filiale  = Filiale::create(['nom_filiale' => 'NSIA CI', 'code_filiale' => 'NSIA-CI', 'id_pays' => $this->pays->id_pays, 'statut' => 'active']);
        $this->cabinet  = EntrepriseCac::create(['raison_sociale' => 'DELOITTE CI', 'pays_siege' => $this->pays->id_pays, 'statut' => 'active']);

        $this->admin = $this->creerUtilisateur('admin@test.local', 'admin_it');
        $this->gestionnaire = $this->creerUtilisateur('gestionnaire@test.local', 'gestionnaire_audit');
        $this->auditeur = $this->creerUtilisateur('auditeur@test.local', 'auditeur_it');
        $this->itFiliale = $this->creerUtilisateur('it@nsia-ci.local', 'it_filiale');
        $this->cac = $this->creerUtilisateur('cac@deloitte.local', 'cac', 'externe');

        // Affecter it_filiale à la filiale
        $this->itFiliale->filiales()->attach($this->filiale->id_filiale, [
            'date_affectation' => now(),
            'statut' => 'actif',
        ]);

        $this->periode = PeriodeAudit::create([
            'id_pays'         => $this->pays->id_pays,
            'libelle_periode' => 'Audit 2025 CI',
            'date_debut'      => '2025-01-01',
            'date_fin'        => '2025-12-31',
            'statut_periode'  => 'preparation',
            'created_by'      => $this->admin->id,
        ]);

        $this->equipe = EquipeCac::create([
            'id_periode'        => $this->periode->id_periode,
            'id_filiale'        => $this->filiale->id_filiale,
            'id_entreprise_cac' => $this->cabinet->id_entreprise_cac,
            'libelle'           => 'Équipe DELOITTE CI 2025',
            'statut'            => 'active',
        ]);

        $this->equipe->membres()->attach($this->cac->id, [
            'role_equipe' => 'manager',
            'date_debut'  => '2025-01-01',
            'is_lead'     => true,
        ]);
    }

    private function creerUtilisateur(string $email, string $role, string $type = 'interne'): User
    {
        $user = User::create([
            'nom'           => strtoupper(explode('@', $email)[0]),
            'prenom'        => ucfirst(explode('@', $email)[0]),
            'email'         => $email,
            'password'      => bcrypt('password'),
            'type_compte'   => $type,
            'statut_compte' => 'actif',
        ]);
        $user->assignRole($role);
        return $user;
    }

    // ══════════════════════════════════════════════════════════
    // 1. CRÉATION D'UN AUDIT
    // ══════════════════════════════════════════════════════════

    public function test_gestionnaire_peut_creer_un_audit(): void
    {
        $response = $this->actingAs($this->gestionnaire)
            ->post(route('audits.store'), [
                'id_periode'    => $this->periode->id_periode,
                'id_filiale'    => $this->filiale->id_filiale,
                'id_equipe_cac' => $this->equipe->id_equipe_cac,
                'description'   => 'Audit annuel de la filiale NSIA CI',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('audits', [
            'id_filiale'   => $this->filiale->id_filiale,
            'id_periode'   => $this->periode->id_periode,
            'statut_audit' => 'en_preparation',
            'type_audit'   => 'IT',
        ]);

        // La référence suit le pattern AUD-YYYY-XX-NNN
        $audit = Audit::first();
        $this->assertMatchesRegularExpression('/^AUD-\d{4}-[A-Z]+-\d{3}$/', $audit->reference_audit);
    }

    public function test_it_filiale_ne_peut_pas_creer_un_audit(): void
    {
        $response = $this->actingAs($this->itFiliale)
            ->post(route('audits.store'), [
                'id_periode'    => $this->periode->id_periode,
                'id_filiale'    => $this->filiale->id_filiale,
                'id_equipe_cac' => $this->equipe->id_equipe_cac,
            ]);

        $response->assertForbidden();
        $this->assertDatabaseCount('audits', 0);
    }

    public function test_cac_ne_peut_pas_creer_un_audit(): void
    {
        $response = $this->actingAs($this->cac)
            ->post(route('audits.store'), [
                'id_periode'    => $this->periode->id_periode,
                'id_filiale'    => $this->filiale->id_filiale,
                'id_equipe_cac' => $this->equipe->id_equipe_cac,
            ]);

        $response->assertForbidden();
    }

    public function test_impossible_de_creer_deux_audits_pour_la_meme_filiale_meme_periode(): void
    {
        $this->actingAs($this->gestionnaire)
            ->post(route('audits.store'), [
                'id_periode'    => $this->periode->id_periode,
                'id_filiale'    => $this->filiale->id_filiale,
                'id_equipe_cac' => $this->equipe->id_equipe_cac,
            ]);

        $response = $this->actingAs($this->gestionnaire)
            ->post(route('audits.store'), [
                'id_periode'    => $this->periode->id_periode,
                'id_filiale'    => $this->filiale->id_filiale,
                'id_equipe_cac' => $this->equipe->id_equipe_cac,
            ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseCount('audits', 1);
    }

    // ══════════════════════════════════════════════════════════
    // 2. AJOUT DE BESOINS (PAR LE CAC)
    // ══════════════════════════════════════════════════════════

    public function test_cac_peut_ajouter_un_besoin(): void
    {
        $audit = $this->creerAudit();

        $response = $this->actingAs($this->cac)
            ->post(route('besoins.store'), [
                'id_audit'      => $audit->id_audit,
                'intitule'      => 'Politique de gestion des accès',
                'description'   => 'Fournir la politique documentée de gestion des accès logiques',
                'date_echeance' => '2025-06-30',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('besoins', [
            'id_audit'  => $audit->id_audit,
            'intitule'  => 'Politique de gestion des accès',
            'statut_besoin' => 'publie',
        ]);
    }

    public function test_it_filiale_ne_peut_pas_ajouter_un_besoin(): void
    {
        $audit = $this->creerAudit();

        $response = $this->actingAs($this->itFiliale)
            ->post(route('besoins.store'), [
                'id_audit'    => $audit->id_audit,
                'intitule'    => 'Test',
                'description' => 'Test',
            ]);

        $response->assertForbidden();
    }

    public function test_reference_besoin_auto_generee_si_absente(): void
    {
        $audit = $this->creerAudit();

        $this->actingAs($this->cac)
            ->post(route('besoins.store'), [
                'id_audit'      => $audit->id_audit,
                'intitule'      => 'Besoin sans référence',
                'description'   => 'Description',
                'date_echeance' => '2025-06-30',
            ]);

        $besoin = Besoin::first();
        $this->assertNotNull($besoin->reference_besoin);
        $this->assertNotEmpty($besoin->reference_besoin);
    }

    // ══════════════════════════════════════════════════════════
    // 3. UPLOAD D'ÉVIDENCE (PAR L'IT FILIALE)
    // ══════════════════════════════════════════════════════════

    public function test_it_filiale_peut_uploader_une_evidence(): void
    {
        $besoin = $this->creerBesoin();

        $fichier = UploadedFile::fake()->create('politique_acces.pdf', 500, 'application/pdf');

        $response = $this->actingAs($this->itFiliale)
            ->post(route('besoins.upload', $besoin->id_besoin), [
                'fichier'     => $fichier,
                'titre'       => 'Politique des accès v1',
                'commentaire' => 'Document approuvé par la direction',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('evidences', [
            'id_besoin'       => $besoin->id_besoin,
            'titre'           => 'Politique des accès v1',
            'statut_evidence' => 'brouillon',
            'is_active'       => 1,
            'version'         => 1,
        ]);

        // Statut besoin passe à en_cours
        $this->assertEquals('en_cours', $besoin->fresh()->statut_besoin);
    }

    public function test_upload_cree_une_nouvelle_version_et_desactive_lancienne(): void
    {
        $besoin = $this->creerBesoin();
        $fichier1 = UploadedFile::fake()->create('v1.pdf', 100, 'application/pdf');
        $fichier2 = UploadedFile::fake()->create('v2.pdf', 200, 'application/pdf');

        $this->actingAs($this->itFiliale)
            ->post(route('besoins.upload', $besoin->id_besoin), ['fichier' => $fichier1]);

        $this->actingAs($this->itFiliale)
            ->post(route('besoins.upload', $besoin->id_besoin), ['fichier' => $fichier2]);

        $evidences = Evidence::where('id_besoin', $besoin->id_besoin)->get();
        $this->assertCount(2, $evidences);
        $this->assertEquals(0, $evidences->firstWhere('version', 1)->is_active);
        $this->assertEquals(1, $evidences->firstWhere('version', 2)->is_active);
    }

    // ══════════════════════════════════════════════════════════
    // 4. SOUMISSION D'ÉVIDENCE (TRANSITION en_preparation → en_validation)
    // ══════════════════════════════════════════════════════════

    public function test_soumission_evidence_declenche_transition_vers_en_validation(): void
    {
        $evidence = $this->creerEvidence();
        $audit = $evidence->besoin->audit;

        $this->assertEquals('en_preparation', $audit->statut_audit);

        $response = $this->actingAs($this->itFiliale)
            ->post(route('evidences.soumettre', $evidence->id_evidence));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertEquals('soumise', $evidence->fresh()->statut_evidence);
        $this->assertEquals('en_validation', $audit->fresh()->statut_audit);
    }

    public function test_impossible_de_soumettre_une_evidence_deja_soumise(): void
    {
        $evidence = $this->creerEvidence();
        $evidence->update(['statut_evidence' => 'soumise']);

        $response = $this->actingAs($this->itFiliale)
            ->post(route('evidences.soumettre', $evidence->id_evidence));

        $response->assertSessionHas('error');
    }

    // ══════════════════════════════════════════════════════════
    // 5. VALIDATION D'ÉVIDENCE (PAR L'AUDITEUR IT)
    // ══════════════════════════════════════════════════════════

    public function test_auditeur_peut_valider_une_evidence(): void
    {
        $evidence = $this->creerEvidenceSoumise();

        $response = $this->actingAs($this->auditeur)
            ->post(route('evidences.valider', $evidence->id_evidence), [
                'commentaire' => 'Document conforme aux exigences.',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertEquals('validee', $evidence->fresh()->statut_evidence);
        $this->assertEquals('satisfait', $evidence->besoin->fresh()->statut_besoin);

        // Une entrée de validation est créée
        $this->assertDatabaseHas('validations', [
            'id_evidence'  => $evidence->id_evidence,
            'validated_by' => $this->auditeur->id,
            'decision'     => 'valide',
        ]);
    }

    public function test_auto_validation_interdite_uploader_ne_peut_pas_valider_sa_propre_evidence(): void
    {
        $evidence = $this->creerEvidenceSoumise();
        // Simuler que l'auditeur est aussi l'uploader
        $evidence->update(['uploaded_by' => $this->auditeur->id]);

        $response = $this->actingAs($this->auditeur)
            ->post(route('evidences.valider', $evidence->id_evidence));

        $response->assertSessionHas('error');
        $this->assertNotEquals('validee', $evidence->fresh()->statut_evidence);
    }

    public function test_auditeur_peut_rejeter_une_evidence_avec_commentaire(): void
    {
        $evidence = $this->creerEvidenceSoumise();

        $response = $this->actingAs($this->auditeur)
            ->post(route('evidences.rejeter', $evidence->id_evidence), [
                'commentaire' => 'Document incomplet, page 3 manquante.',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertEquals('rejetee', $evidence->fresh()->statut_evidence);
        $this->assertEquals('non_satisfait', $evidence->besoin->fresh()->statut_besoin);
    }

    public function test_rejet_sans_commentaire_est_refuse(): void
    {
        $evidence = $this->creerEvidenceSoumise();

        $response = $this->actingAs($this->auditeur)
            ->post(route('evidences.rejeter', $evidence->id_evidence), [
                'commentaire' => '',
            ]);

        $response->assertSessionHasErrors('commentaire');
        $this->assertNotEquals('rejetee', $evidence->fresh()->statut_evidence);
    }

    // ══════════════════════════════════════════════════════════
    // 6. AUTO-PUBLICATION QUAND TOUTES LES ÉVIDENCES SONT VALIDÉES
    // ══════════════════════════════════════════════════════════

    public function test_audit_publie_automatiquement_quand_toutes_evidences_validees(): void
    {
        [$audit, $besoin1, $besoin2] = $this->creerAuditAvecDeuxBesoins();

        $ev1 = $this->uploadEtSoumettre($besoin1);
        $ev2 = $this->uploadEtSoumettre($besoin2);

        // Valider la première
        $this->actingAs($this->auditeur)
            ->post(route('evidences.valider', $ev1->id_evidence));

        $this->assertEquals('en_validation', $audit->fresh()->statut_audit);

        // Valider la deuxième → déclenche la publication automatique
        $response = $this->actingAs($this->auditeur)
            ->post(route('evidences.valider', $ev2->id_evidence));

        $response->assertSessionHas('success');
        $auditFresh = $audit->fresh();
        $this->assertEquals('publie_cac', $auditFresh->statut_audit);
        $this->assertNotNull($auditFresh->publie_at);
    }

    // ══════════════════════════════════════════════════════════
    // 7. OBSERVATIONS (PAR LE CAC)
    // ══════════════════════════════════════════════════════════

    public function test_cac_peut_ajouter_une_observation(): void
    {
        $audit = $this->creerAuditPublieCac();

        $response = $this->actingAs($this->cac)
            ->post(route('observations.store'), [
                'id_audit'        => $audit->id_audit,
                'type_observation'=> 'non_conformite',
                'niveau_risque'   => 'eleve',
                'titre'           => 'Absence de politique de backup',
                'description'     => 'Aucune politique de sauvegarde documentée n\'a été trouvée.',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('observations', [
            'id_audit'         => $audit->id_audit,
            'type_observation' => 'non_conformite',
            'niveau_risque'    => 'eleve',
            'titre'            => 'Absence de politique de backup',
            'statut_suivi'     => 'ouverte',
        ]);
    }

    public function test_it_filiale_peut_mettre_a_jour_le_suivi_dune_observation(): void
    {
        $audit = $this->creerAuditPublieCac();
        $observation = $this->creerObservation($audit);

        $response = $this->actingAs($this->itFiliale)
            ->patch(route('observations.suivi', $observation->id_observation), [
                'statut_suivi'      => 'en_cours',
                'action_corrective' => 'Rédaction de la politique en cours.',
                'date_echeance'     => '2025-06-30',
            ]);

        $response->assertRedirect();
        $this->assertEquals('en_cours', $observation->fresh()->statut_suivi);
    }

    // ══════════════════════════════════════════════════════════
    // 8. RAPPORTS (PAR LE CAC)
    // ══════════════════════════════════════════════════════════

    public function test_cac_peut_generer_un_rapport_mi_parcours(): void
    {
        $audit = $this->creerAuditPublieCac();

        $response = $this->actingAs($this->cac)
            ->post(route('rapports.store'), [
                'id_audit'     => $audit->id_audit,
                'type_rapport' => 'Mi-Parcours',
                'titre'        => 'Rapport Mi-Parcours Q1 2025',
                'synthese'     => 'L\'audit progresse conformément au planning. 3 besoins sur 5 validés.',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('rapports_audit', [
            'id_audit'     => $audit->id_audit,
            'type_rapport' => 'Mi-Parcours',
        ]);

        // L'audit reste publie_cac (pas de changement de statut pour mi-parcours)
        $this->assertEquals('publie_cac', $audit->fresh()->statut_audit);
    }

    public function test_cac_peut_generer_un_rapport_final_conforme(): void
    {
        $audit = $this->creerAuditPublieCac();

        $response = $this->actingAs($this->cac)
            ->post(route('rapports.store'), [
                'id_audit'     => $audit->id_audit,
                'type_rapport' => 'final',
                'titre'        => 'Rapport Final 2025',
                'synthese'     => 'Tous les besoins ont été satisfaits.',
                'conclusion'   => 'conforme',
            ]);

        $response->assertSessionHas('success');

        $auditFresh = $audit->fresh();
        $this->assertEquals('approuve', $auditFresh->statut_audit);
        $this->assertNotNull($auditFresh->cloture_at);
    }

    public function test_rapport_final_non_conforme_passe_audit_en_non_conforme(): void
    {
        $audit = $this->creerAuditPublieCac();

        $this->actingAs($this->cac)
            ->post(route('rapports.store'), [
                'id_audit'     => $audit->id_audit,
                'type_rapport' => 'final',
                'titre'        => 'Rapport Final 2025',
                'synthese'     => 'Des lacunes critiques persistent.',
                'conclusion'   => 'non_conforme',
            ]);

        $this->assertEquals('non_conforme', $audit->fresh()->statut_audit);
    }

    public function test_impossible_de_creer_deux_rapports_finaux(): void
    {
        $audit = $this->creerAuditPublieCac();

        $this->actingAs($this->cac)->post(route('rapports.store'), [
            'id_audit' => $audit->id_audit, 'type_rapport' => 'final',
            'titre' => 'Final 1', 'synthese' => 'Ok', 'conclusion' => 'conforme',
        ]);

        $response = $this->actingAs($this->cac)->post(route('rapports.store'), [
            'id_audit' => $audit->id_audit, 'type_rapport' => 'final',
            'titre' => 'Final 2', 'synthese' => 'Ok 2', 'conclusion' => 'conforme',
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseCount('rapports_audit', 1);
    }

    public function test_cac_non_membre_de_lequipe_ne_peut_pas_generer_rapport(): void
    {
        $audit = $this->creerAuditPublieCac();

        // Créer un autre CAC qui n'est pas dans l'équipe
        $autreCAC = $this->creerUtilisateur('autre_cac@test.local', 'cac', 'externe');

        $response = $this->actingAs($autreCAC)
            ->post(route('rapports.store'), [
                'id_audit'     => $audit->id_audit,
                'type_rapport' => 'Mi-Parcours',
                'titre'        => 'Test',
                'synthese'     => 'Test',
            ]);

        // Le CAC hors équipe ne peut pas voir l'audit → 403 avant même d'atteindre le contrôleur
        $response->assertForbidden();
        $this->assertDatabaseCount('rapports_audit', 0);
    }

    // ══════════════════════════════════════════════════════════
    // 9. RÉ-AUDIT (APRÈS NON-CONFORMITÉ)
    // ══════════════════════════════════════════════════════════

    public function test_gestionnaire_peut_creer_un_reaudit_apres_non_conformite(): void
    {
        $auditNonConforme = $this->creerAuditNonConforme();

        $response = $this->actingAs($this->gestionnaire)
            ->post(route('audits.reaudit', $auditNonConforme->id_audit), [
                'id_equipe_cac' => $this->equipe->id_equipe_cac,
                'description'   => 'Ré-audit correctif suite aux non-conformités détectées.',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $reaudit = Audit::where('id_audit_origine', $auditNonConforme->id_audit)->first();
        $this->assertNotNull($reaudit);
        $this->assertEquals('correctif', $reaudit->type_audit);
        $this->assertEquals('en_preparation', $reaudit->statut_audit);
        $this->assertStringContainsString('-R1', $reaudit->reference_audit);

        // Les besoins sont copiés
        $this->assertEquals(
            $auditNonConforme->besoins()->count(),
            $reaudit->besoins()->count()
        );
    }

    public function test_reaudit_impossible_si_audit_conforme(): void
    {
        $audit = $this->creerAuditPublieCac();
        $audit->update(['statut_audit' => 'approuve']);

        $response = $this->actingAs($this->gestionnaire)
            ->post(route('audits.reaudit', $audit->id_audit), [
                'id_equipe_cac' => $this->equipe->id_equipe_cac,
            ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseCount('audits', 1);
    }

    public function test_it_filiale_ne_peut_pas_lancer_un_reaudit(): void
    {
        $audit = $this->creerAuditNonConforme();

        $response = $this->actingAs($this->itFiliale)
            ->post(route('audits.reaudit', $audit->id_audit), [
                'id_equipe_cac' => $this->equipe->id_equipe_cac,
            ]);

        $response->assertForbidden();
    }

    // ══════════════════════════════════════════════════════════
    // 10. CONTRÔLE D'ACCÈS — VISIBILITÉ PAR RÔLE
    // ══════════════════════════════════════════════════════════

    public function test_cac_ne_voit_pas_les_evidences_avant_publication(): void
    {
        $audit = $this->creerAudit();
        $besoin = $this->creerBesoinPour($audit);
        $this->uploadEtSoumettre($besoin);

        $response = $this->actingAs($this->cac)
            ->get(route('audits.show', $audit->id_audit));

        $response->assertOk();

        // La propriété evidences_hidden doit être true pour le CAC avant publication
        $data = $response->original->getData();
        $besoins = $data['page']['props']['audit']['besoins'];
        $this->assertTrue($besoins[0]['evidences_hidden']);
    }

    public function test_cac_voit_les_evidences_apres_publication(): void
    {
        $audit = $this->creerAuditPublieCac();

        $response = $this->actingAs($this->cac)
            ->get(route('audits.show', $audit->id_audit));

        $response->assertOk();
        $data = $response->original->getData();
        $besoins = $data['page']['props']['audit']['besoins'];
        $this->assertFalse($besoins[0]['evidences_hidden']);
    }

    public function test_it_filiale_ne_voit_que_ses_propres_audits(): void
    {
        // Filiale 2 avec un autre audit
        $filiale2 = Filiale::create(['nom_filiale' => 'NSIA SN', 'code_filiale' => 'NSIA-SN', 'id_pays' => $this->pays->id_pays]);
        $equipe2 = EquipeCac::create([
            'id_periode'        => $this->periode->id_periode,
            'id_filiale'        => $filiale2->id_filiale,
            'id_entreprise_cac' => $this->cabinet->id_entreprise_cac,
            'libelle'           => 'Équipe NSIA SN 2025',
            'statut'            => 'active',
        ]);

        // Audit pour filiale1 (accessible à itFiliale)
        $auditVisible = $this->creerAudit();

        // Audit pour filiale2 (NON accessible à itFiliale)
        Audit::create([
            'id_periode'      => $this->periode->id_periode,
            'id_filiale'      => $filiale2->id_filiale,
            'id_equipe_cac'   => $equipe2->id_equipe_cac,
            'reference_audit' => 'AUD-2025-SN-001',
            'type_audit'      => 'IT',
            'statut_audit'    => 'en_preparation',
            'created_by'      => $this->gestionnaire->id,
        ]);

        $response = $this->actingAs($this->itFiliale)
            ->get(route('audits.index'));

        $audits = $response->original->getData()['page']['props']['audits']['data'];
        $this->assertCount(1, $audits);
        $this->assertEquals($auditVisible->reference_audit, $audits[0]['reference']);
    }

    // ══════════════════════════════════════════════════════════
    // 11. CLÔTURE D'UN AUDIT
    // ══════════════════════════════════════════════════════════

    public function test_gestionnaire_peut_cloturer_un_audit_approuve(): void
    {
        $audit = $this->creerAuditPublieCac();
        $audit->update(['statut_audit' => 'approuve']);

        $response = $this->actingAs($this->gestionnaire)
            ->post(route('audits.cloturer', $audit->id_audit));

        $response->assertRedirect();
        $this->assertEquals('cloture', $audit->fresh()->statut_audit);
    }

    public function test_impossible_de_modifier_un_audit_cloture(): void
    {
        $audit = $this->creerAudit();
        $audit->update(['statut_audit' => 'cloture']);
        $besoin = $this->creerBesoinPour($audit);

        // CAC ne peut pas ajouter d'observation sur un audit clôturé
        $response = $this->actingAs($this->cac)
            ->post(route('observations.store'), [
                'id_audit'         => $audit->id_audit,
                'type_observation' => 'remarque',
                'niveau_risque'    => 'faible',
                'titre'            => 'Test',
                'description'      => 'Test',
            ]);

        // Doit échouer car l'audit est en lecture seule
        $this->assertDatabaseCount('observations', 0);
    }

    // ══════════════════════════════════════════════════════════
    // 12. WORKFLOW COMPLET (HAPPY PATH)
    // ══════════════════════════════════════════════════════════

    public function test_workflow_complet_conforme(): void
    {
        // 1. Gestionnaire crée l'audit
        $this->actingAs($this->gestionnaire)
            ->post(route('audits.store'), [
                'id_periode'    => $this->periode->id_periode,
                'id_filiale'    => $this->filiale->id_filiale,
                'id_equipe_cac' => $this->equipe->id_equipe_cac,
                'description'   => 'Audit IT annuel',
            ]);

        $audit = Audit::first();
        $this->assertEquals('en_preparation', $audit->statut_audit);

        // 2. CAC ajoute deux besoins
        $this->actingAs($this->cac)->post(route('besoins.store'), [
            'id_audit' => $audit->id_audit,
            'intitule' => 'Politique accès', 'description' => 'Doc accès',
            'date_echeance' => '2025-06-30',
        ]);
        $this->actingAs($this->cac)->post(route('besoins.store'), [
            'id_audit' => $audit->id_audit,
            'intitule' => 'Plan continuité', 'description' => 'PCA',
            'date_echeance' => '2025-09-30',
        ]);

        $besoins = $audit->fresh()->besoins;
        $this->assertCount(2, $besoins);

        // 3. IT Filiale uploade et soumet les évidences
        foreach ($besoins as $besoin) {
            $fichier = UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf');
            $this->actingAs($this->itFiliale)
                ->post(route('besoins.upload', $besoin->id_besoin), ['fichier' => $fichier]);

            $evidence = Evidence::where('id_besoin', $besoin->id_besoin)->first();
            $this->actingAs($this->itFiliale)
                ->post(route('evidences.soumettre', $evidence->id_evidence));
        }

        $this->assertEquals('en_validation', $audit->fresh()->statut_audit);

        // 4. Auditeur valide toutes les évidences
        $evidences = Evidence::whereIn('id_besoin', $besoins->pluck('id_besoin'))->get();
        foreach ($evidences as $evidence) {
            $this->actingAs($this->auditeur)
                ->post(route('evidences.valider', $evidence->id_evidence), ['commentaire' => 'OK']);
        }

        // 5. L'audit est automatiquement publié
        $this->assertEquals('publie_cac', $audit->fresh()->statut_audit);

        // 6. CAC ajoute une observation
        $this->actingAs($this->cac)->post(route('observations.store'), [
            'id_audit'         => $audit->id_audit,
            'type_observation' => 'recommandation',
            'niveau_risque'    => 'faible',
            'titre'            => 'Amélioration suggérée',
            'description'      => 'Prévoir une révision annuelle de la politique.',
        ]);

        $this->assertDatabaseCount('observations', 1);

        // 7. CAC génère le rapport final conforme
        $this->actingAs($this->cac)->post(route('rapports.store'), [
            'id_audit'     => $audit->id_audit,
            'type_rapport' => 'final',
            'titre'        => 'Rapport Final 2025',
            'synthese'     => 'Tous les contrôles ont été satisfaits.',
            'conclusion'   => 'conforme',
        ]);

        // 8. Statut final : approuvé
        $this->assertEquals('approuve', $audit->fresh()->statut_audit);

        // 9. Gestionnaire clôture l'audit
        $this->actingAs($this->gestionnaire)
            ->post(route('audits.cloturer', $audit->id_audit));

        $this->assertEquals('cloture', $audit->fresh()->statut_audit);
    }

    public function test_workflow_complet_non_conforme_avec_reaudit(): void
    {
        $audit = $this->creerAuditPublieCac();

        // CAC génère rapport final non conforme
        $this->actingAs($this->cac)->post(route('rapports.store'), [
            'id_audit'     => $audit->id_audit,
            'type_rapport' => 'final',
            'titre'        => 'Rapport Final NC',
            'synthese'     => 'Des lacunes critiques persistent.',
            'conclusion'   => 'non_conforme',
        ]);

        $this->assertEquals('non_conforme', $audit->fresh()->statut_audit);

        // Gestionnaire lance le ré-audit
        $this->actingAs($this->gestionnaire)
            ->post(route('audits.reaudit', $audit->id_audit), [
                'id_equipe_cac' => $this->equipe->id_equipe_cac,
                'description'   => 'Ré-audit correctif',
            ]);

        $reaudit = Audit::where('id_audit_origine', $audit->id_audit)->first();
        $this->assertNotNull($reaudit);
        $this->assertEquals('correctif', $reaudit->type_audit);
        $this->assertStringContainsString($audit->reference_audit . '-R1', $reaudit->reference_audit);

        // Les besoins sont copiés
        $this->assertEquals($audit->besoins()->count(), $reaudit->besoins()->count());
    }

    // ══════════════════════════════════════════════════════════
    // HELPERS
    // ══════════════════════════════════════════════════════════

    private function creerAudit(): Audit
    {
        return Audit::create([
            'id_periode'      => $this->periode->id_periode,
            'id_filiale'      => $this->filiale->id_filiale,
            'id_equipe_cac'   => $this->equipe->id_equipe_cac,
            'reference_audit' => 'AUD-2025-CI-001',
            'type_audit'      => 'IT',
            'statut_audit'    => 'en_preparation',
            'created_by'      => $this->gestionnaire->id,
        ]);
    }

    private function creerBesoin(): Besoin
    {
        $audit = $this->creerAudit();
        return $this->creerBesoinPour($audit);
    }

    private function creerBesoinPour(Audit $audit): Besoin
    {
        return Besoin::create([
            'id_audit'        => $audit->id_audit,
            'reference_besoin'=> 'B-001',
            'intitule'        => 'Politique de gestion des accès',
            'description'     => 'Fournir la politique documentée',
            'statut_besoin'   => 'publie',
            'verrouille'      => false,
            'created_by'      => $this->cac->id,
        ]);
    }

    private function creerEvidence(): Evidence
    {
        $besoin = $this->creerBesoin();
        $fichier = UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf');
        return Evidence::uploadPourBesoin($besoin, $fichier, $this->itFiliale->id, 'Document test');
    }

    private function creerEvidenceSoumise(): Evidence
    {
        $evidence = $this->creerEvidence();
        $evidence->soumettre();
        $evidence->besoin->audit->passerEnValidationSiPossible();
        return $evidence;
    }

    private function uploadEtSoumettre(Besoin $besoin): Evidence
    {
        $fichier = UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf');
        $evidence = Evidence::uploadPourBesoin($besoin, $fichier, $this->itFiliale->id);
        $evidence->soumettre();
        $besoin->audit->passerEnValidationSiPossible();
        return $evidence;
    }

    private function creerAuditAvecDeuxBesoins(): array
    {
        $audit = $this->creerAudit();
        $besoin1 = Besoin::create([
            'id_audit' => $audit->id_audit, 'reference_besoin' => 'B-001',
            'intitule' => 'Besoin 1', 'description' => 'Desc 1',
            'statut_besoin' => 'publie', 'verrouille' => false, 'created_by' => $this->cac->id,
        ]);
        $besoin2 = Besoin::create([
            'id_audit' => $audit->id_audit, 'reference_besoin' => 'B-002',
            'intitule' => 'Besoin 2', 'description' => 'Desc 2',
            'statut_besoin' => 'publie', 'verrouille' => false, 'created_by' => $this->cac->id,
        ]);
        return [$audit, $besoin1, $besoin2];
    }

    private function creerAuditPublieCac(): Audit
    {
        [$audit, $besoin1, $besoin2] = $this->creerAuditAvecDeuxBesoins();

        $ev1 = $this->uploadEtSoumettre($besoin1);
        $ev2 = $this->uploadEtSoumettre($besoin2);

        $this->actingAs($this->auditeur)
            ->post(route('evidences.valider', $ev1->id_evidence), ['commentaire' => 'OK']);
        $this->actingAs($this->auditeur)
            ->post(route('evidences.valider', $ev2->id_evidence), ['commentaire' => 'OK']);

        return $audit->fresh();
    }

    private function creerObservation(Audit $audit): \App\Models\Observation
    {
        return \App\Models\Observation::create([
            'id_audit'         => $audit->id_audit,
            'type_observation' => 'non_conformite',
            'niveau_risque'    => 'eleve',
            'titre'            => 'Observation test',
            'description'      => 'Description test',
            'statut_suivi'     => 'ouverte',
            'created_by'       => $this->cac->id,
        ]);
    }

    private function creerAuditNonConforme(): Audit
    {
        $audit = $this->creerAuditPublieCac();

        // Ajouter un besoin pour le ré-audit
        Besoin::create([
            'id_audit' => $audit->id_audit, 'reference_besoin' => 'B-003',
            'intitule' => 'Besoin NC', 'description' => 'Desc',
            'statut_besoin' => 'non_satisfait', 'verrouille' => false, 'created_by' => $this->cac->id,
        ]);

        $this->actingAs($this->cac)->post(route('rapports.store'), [
            'id_audit'     => $audit->id_audit,
            'type_rapport' => 'final',
            'titre'        => 'Rapport NC',
            'synthese'     => 'Lacunes critiques.',
            'conclusion'   => 'non_conforme',
        ]);

        return $audit->fresh();
    }
}
