<?php

class StructurePedagogique {
    
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    

    
    
    public function creerFiliere($donnees) {
        $stmt = $this->pdo->prepare('
            INSERT INTO filieres (
                alias, intitule, description, annee_accreditation,
                coordinateur_id, duree_etudes, nombre_semestres,
                niveau_etude, code_filiere
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        
        $stmt->execute([
            $donnees['alias'],
            $donnees['intitule'],
            $donnees['description'] ?? null,
            $donnees['annee_accreditation'] ?? null,
            $donnees['coordinateur_id'] ?? null,
            $donnees['duree_etudes'] ?? 3,
            $donnees['nombre_semestres'] ?? 6,
            $donnees['niveau_etude'] ?? null,
            $donnees['code_filiere'] ?? null,
        ]);
        
        return $this->pdo->lastInsertId();
    }
    
    
    public function listerFilieres() {
        $stmt = $this->pdo->query('
            SELECT 
                f.*,
                CONCAT(e.prenom, " ", e.nom) as coordinateur_nom
            FROM filieres f
            LEFT JOIN enseignants e ON f.coordinateur_id = e.id
            WHERE f.deleted_at IS NULL
            ORDER BY f.alias
        ');
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    

    
    
    public function creerClasse($donnees) {
        $stmt = $this->pdo->prepare('
            INSERT INTO classes (
                filiere_id, code_classe, libelle, niveau, semestre,
                effectif_max, responsable_id, salle_principale
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ');
        
        $stmt->execute([
            $donnees['filiere_id'],
            $donnees['code_classe'],
            $donnees['libelle'],
            $donnees['niveau'],
            $donnees['semestre'] ?? null,
            $donnees['effectif_max'] ?? 40,
            $donnees['responsable_id'] ?? null,
            $donnees['salle_principale'] ?? null,
        ]);
        
        return $this->pdo->lastInsertId();
    }
    
    
    public function listerClasses($filiere_id = null) {
        $sql = 'SELECT * FROM vue_classes_actives';
        $params = [];
        
        if ($filiere_id) {
            $sql .= ' WHERE filiere_id = ?';
            $params[] = $filiere_id;
        }
        
        $sql .= ' ORDER BY filiere_alias, niveau, code_classe';
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    
    public function obtenirClasseAvecModules($classe_id, $annee_academique = null) {
        $annee = $annee_academique ?? date('Y') . '-' . (date('Y') + 1);
        
        $stmt = $this->pdo->prepare('
            SELECT * FROM vue_modules_par_classe
            WHERE classe_id = ? AND annee_academique = ?
        ');
        
        $stmt->execute([$classe_id, $annee]);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    

    
    
    public function creerModule($donnees) {
        $stmt = $this->pdo->prepare('
            INSERT INTO modules (
                code_module, titre, description, niveau, semestre,
                filiere_id, credit_ects, volume_horaire, type_module,
                responsable_id
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        
        $stmt->execute([
            $donnees['code_module'],
            $donnees['titre'],
            $donnees['description'] ?? null,
            $donnees['niveau'],
            $donnees['semestre'] ?? null,
            $donnees['filiere_id'] ?? null,
            $donnees['credit_ects'] ?? 0,
            $donnees['volume_horaire'] ?? null,
            $donnees['type_module'] ?? 'Majeur',
            $donnees['responsable_id'] ?? null,
        ]);
        
        return $this->pdo->lastInsertId();
    }
    
    
    public function affecterModuleAClasse($classe_id, $module_id, $annee_academique = null) {
        $annee = $annee_academique ?? date('Y') . '-' . (date('Y') + 1);
        
        $stmt = $this->pdo->prepare('
            INSERT INTO classe_module_relation (
                classe_id, module_id, annee_academique, statut
            ) VALUES (?, ?, ?, "Actif")
        ');
        
        $stmt->execute([$classe_id, $module_id, $annee]);
        
        return $this->pdo->lastInsertId();
    }
    
    
    public function listerModules($niveau = null, $semestre = null, $filiere_id = null) {
        $sql = 'SELECT * FROM modules WHERE deleted_at IS NULL';
        $params = [];
        
        if ($niveau) {
            $sql .= ' AND niveau = ?';
            $params[] = $niveau;
        }
        
        if ($semestre) {
            $sql .= ' AND semestre = ?';
            $params[] = $semestre;
        }
        
        if ($filiere_id) {
            $sql .= ' AND filiere_id = ?';
            $params[] = $filiere_id;
        }
        
        $sql .= ' ORDER BY code_module';
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    

    
    
    public function creerElement($donnees) {
        $stmt = $this->pdo->prepare('
            INSERT INTO elements (
                code_element, titre, description, module_id, type_element,
                credit_ects, volume_horaire, volume_cours, volume_tp, volume_td,
                enseignant_id, evaluation_type, poids_cc, poids_examen,
                note_min_passage, prerequis
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        
        $stmt->execute([
            $donnees['code_element'],
            $donnees['titre'],
            $donnees['description'] ?? null,
            $donnees['module_id'],
            $donnees['type_element'] ?? 'Cours',
            $donnees['credit_ects'] ?? 0,
            $donnees['volume_horaire'] ?? null,
            $donnees['volume_cours'] ?? null,
            $donnees['volume_tp'] ?? null,
            $donnees['volume_td'] ?? null,
            $donnees['enseignant_id'] ?? null,
            $donnees['evaluation_type'] ?? 'Examen',
            $donnees['poids_cc'] ?? 30.00,
            $donnees['poids_examen'] ?? 70.00,
            $donnees['note_min_passage'] ?? 10.00,
            $donnees['prerequis'] ?? null,
        ]);
        
        return $this->pdo->lastInsertId();
    }
    
    
    public function listerElements($module_id) {
        $stmt = $this->pdo->prepare('
            SELECT 
                e.*,
                CONCAT(ens.prenom, " ", ens.nom) as enseignant_nom
            FROM elements e
            LEFT JOIN enseignants ens ON e.enseignant_id = ens.id
            WHERE e.module_id = ? AND e.deleted_at IS NULL
            ORDER BY e.code_element
        ');
        
        $stmt->execute([$module_id]);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    

    
    
    public function creerEnseignant($donnees) {
        $stmt = $this->pdo->prepare('
            INSERT INTO enseignants (
                utilisateur_id, nom, prenom, cin, email, telephone,
                specialite, numero_employe, bureau, date_embauche,
                grade_academique
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        
        $stmt->execute([
            $donnees['utilisateur_id'],
            $donnees['nom'],
            $donnees['prenom'],
            $donnees['cin'],
            $donnees['email'],
            $donnees['telephone'],
            $donnees['specialite'] ?? null,
            $donnees['numero_employe'] ?? null,
            $donnees['bureau'] ?? null,
            $donnees['date_embauche'] ?? null,
            $donnees['grade_academique'] ?? null,
        ]);
        
        return $this->pdo->lastInsertId();
    }
    
    
    public function listerEnseignants() {
        $stmt = $this->pdo->query('
            SELECT 
                e.*,
                u.login,
                u.enabled,
                u.locked
            FROM enseignants e
            LEFT JOIN utilisateurs u ON e.utilisateur_id = u.id
            WHERE e.deleted_at IS NULL
            ORDER BY e.nom, e.prenom
        ');
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    
    public function obtenirElementsEnseignant($enseignant_id) {
        $stmt = $this->pdo->prepare('
            SELECT * FROM vue_elements_par_enseignant
            WHERE enseignant_id = ?
            ORDER BY filiere_alias, code_module, element_titre
        ');
        
        $stmt->execute([$enseignant_id]);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    

    
    
    public function obtenirStructureComplete() {
        $stmt = $this->pdo->query('
            SELECT * FROM vue_structure_pedagogique
        ');
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    
    public function obtenirStatistiquesFiliere($filiere_id) {
        $data = [];
        

        $stmt = $this->pdo->prepare('
            SELECT COUNT(*) as total FROM classes 
            WHERE filiere_id = ? AND deleted_at IS NULL
        ');
        $stmt->execute([$filiere_id]);
        $data['nb_classes'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        

        $stmt = $this->pdo->prepare('
            SELECT COUNT(DISTINCT et.id) as total 
            FROM etudiants et
            JOIN classes c ON et.id IN (
                SELECT id FROM etudiants WHERE classe_id = c.id
            )
            WHERE c.filiere_id = ? AND et.deleted_at IS NULL
        ');
        $stmt->execute([$filiere_id]);
        $data['nb_etudiants'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
        

        $stmt = $this->pdo->prepare('
            SELECT COUNT(*) as total FROM modules 
            WHERE filiere_id = ? AND deleted_at IS NULL
        ');
        $stmt->execute([$filiere_id]);
        $data['nb_modules'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        

        $stmt = $this->pdo->prepare('
            SELECT COUNT(DISTINCT e.enseignant_id) as total 
            FROM elements e
            JOIN modules m ON e.module_id = m.id
            WHERE m.filiere_id = ? AND e.deleted_at IS NULL AND e.enseignant_id IS NOT NULL
        ');
        $stmt->execute([$filiere_id]);
        $data['nb_enseignants'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
        
        return $data;
    }

    public function obtenirFiliere($id) {
        $stmt = $this->pdo->prepare('
            SELECT f.*, CONCAT(e.prenom, " ", e.nom) as coordinateur_nom
            FROM filieres f
            LEFT JOIN enseignants e ON f.coordinateur_id = e.id
            WHERE f.id = ? AND f.deleted_at IS NULL
        ');
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function modifierFiliere($id, $donnees) {
        $stmt = $this->pdo->prepare('
            UPDATE filieres SET 
                alias = ?, 
                intitule = ?, 
                description = ?,
                annee_accreditation = ?,
                annee_fin_accreditation = ?,
                coordinateur_id = ?, 
                code_filiere = ?,
                duree_etudes = ?, 
                nombre_semestres = ?,
                niveau_etude = ?, 
                updated_at = NOW() 
            WHERE id = ?
        ');
        return $stmt->execute([
            $donnees['alias'],
            $donnees['intitule'],
            $donnees['description'] ?? null,
            $donnees['annee_accreditation'] ?? null,
            $donnees['annee_fin_accreditation'] ?? null,
            $donnees['coordinateur_id'] ?? null,
            $donnees['code_filiere'] ?? null,
            $donnees['duree_etudes'] ?? 3,
            $donnees['nombre_semestres'] ?? 6,
            $donnees['niveau_etude'] ?? null,
            $id
        ]);
    }

    public function supprimerFiliere($id) {
        $stmt = $this->pdo->prepare('UPDATE filieres SET deleted_at = NOW() WHERE id = ?');
        return $stmt->execute([$id]);
    }

    public function obtenirClasse($id) {
        $stmt = $this->pdo->prepare('
            SELECT c.*, f.alias as filiere_alias, CONCAT(e.prenom, " ", e.nom) as responsable_nom
            FROM classes c
            LEFT JOIN filieres f ON c.filiere_id = f.id
            LEFT JOIN enseignants e ON c.responsable_id = e.id
            WHERE c.id = ? AND c.deleted_at IS NULL
        ');
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function modifierClasse($id, $donnees) {
        $stmt = $this->pdo->prepare('
            UPDATE classes SET 
                filiere_id = ?, 
                code_classe = ?, 
                libelle = ?, 
                niveau = ?, 
                semestre = ?,
                effectif_max = ?, 
                responsable_id = ?, 
                salle_principale = ?,
                updated_at = NOW() 
            WHERE id = ?
        ');
        return $stmt->execute([
            $donnees['filiere_id'],
            $donnees['code_classe'],
            $donnees['libelle'],
            $donnees['niveau'],
            $donnees['semestre'] ?? null,
            $donnees['effectif_max'] ?? 40,
            $donnees['responsable_id'] ?? null,
            $donnees['salle_principale'] ?? null,
            $id
        ]);
    }

    public function supprimerClasse($id) {
        $stmt = $this->pdo->prepare('UPDATE classes SET deleted_at = NOW() WHERE id = ?');
        return $stmt->execute([$id]);
    }

    public function obtenirModule($id) {
        $stmt = $this->pdo->prepare('
            SELECT m.*, f.alias as filiere_alias, CONCAT(e.prenom, " ", e.nom) as responsable_nom
            FROM modules m
            LEFT JOIN filieres f ON m.filiere_id = f.id
            LEFT JOIN enseignants e ON m.responsable_id = e.id
            WHERE m.id = ? AND m.deleted_at IS NULL
        ');
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function modifierModule($id, $donnees) {
        $stmt = $this->pdo->prepare('
            UPDATE modules SET 
                code_module = ?, 
                titre = ?, 
                description = ?, 
                niveau = ?, 
                semestre = ?,
                filiere_id = ?, 
                credit_ects = ?, 
                volume_horaire = ?, 
                type_module = ?,
                responsable_id = ?,
                updated_at = NOW() 
            WHERE id = ?
        ');
        return $stmt->execute([
            $donnees['code_module'],
            $donnees['titre'],
            $donnees['description'] ?? null,
            $donnees['niveau'],
            $donnees['semestre'] ?? null,
            $donnees['filiere_id'] ?? null,
            $donnees['credit_ects'] ?? 0,
            $donnees['volume_horaire'] ?? null,
            $donnees['type_module'] ?? 'Majeur',
            $donnees['responsable_id'] ?? null,
            $id
        ]);
    }

    public function supprimerModule($id) {
        $stmt = $this->pdo->prepare('UPDATE modules SET deleted_at = NOW() WHERE id = ?');
        return $stmt->execute([$id]);
    }

    public function obtenirElement($id) {
        $stmt = $this->pdo->prepare('
            SELECT e.*, m.code_module, m.titre as module_titre, CONCAT(ens.prenom, " ", ens.nom) as enseignant_nom
            FROM elements e
            LEFT JOIN modules m ON e.module_id = m.id
            LEFT JOIN enseignants ens ON e.enseignant_id = ens.id
            WHERE e.id = ? AND e.deleted_at IS NULL
        ');
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function modifierElement($id, $donnees) {
        $stmt = $this->pdo->prepare('
            UPDATE elements SET 
                code_element = ?, 
                titre = ?, 
                description = ?, 
                module_id = ?, 
                type_element = ?,
                credit_ects = ?, 
                volume_horaire = ?, 
                volume_cours = ?, 
                volume_tp = ?, 
                volume_td = ?,
                enseignant_id = ?, 
                evaluation_type = ?, 
                poids_cc = ?, 
                poids_examen = ?,
                note_min_passage = ?, 
                prerequis = ?,
                updated_at = NOW() 
            WHERE id = ?
        ');
        return $stmt->execute([
            $donnees['code_element'],
            $donnees['titre'],
            $donnees['description'] ?? null,
            $donnees['module_id'],
            $donnees['type_element'] ?? 'Cours',
            $donnees['credit_ects'] ?? 0,
            $donnees['volume_horaire'] ?? null,
            $donnees['volume_cours'] ?? null,
            $donnees['volume_tp'] ?? null,
            $donnees['volume_td'] ?? null,
            $donnees['enseignant_id'] ?? null,
            $donnees['evaluation_type'] ?? 'Examen',
            $donnees['poids_cc'] ?? 30.00,
            $donnees['poids_examen'] ?? 70.00,
            $donnees['note_min_passage'] ?? 10.00,
            $donnees['prerequis'] ?? null,
            $id
        ]);
    }

    public function supprimerElement($id) {
        $stmt = $this->pdo->prepare('UPDATE elements SET deleted_at = NOW() WHERE id = ?');
        return $stmt->execute([$id]);
    }

    public function dissocierModuleDeClasse($relation_id) {
        $stmt = $this->pdo->prepare('DELETE FROM classe_module_relation WHERE id = ?');
        return $stmt->execute([$relation_id]);
    }

    public function dissocierModuleDeClasseParDetails($classe_id, $module_id, $annee_academique) {
        $stmt = $this->pdo->prepare('DELETE FROM classe_module_relation WHERE classe_id = ? AND module_id = ? AND annee_academique = ?');
        return $stmt->execute([$classe_id, $module_id, $annee_academique]);
    }

    public function importerStructureXML($content) {
        $xml = @simplexml_load_string($content);
        if ($xml === false) {
            throw new Exception("Format XML invalide.");
        }

        $this->pdo->beginTransaction();
        try {
            $importedCount = ['filieres' => 0, 'modules' => 0, 'elements' => 0];

            foreach ($xml->filiere as $xFil) {
                $filiereAlias = trim((string)$xFil['alias']);
                $filiereIntitule = trim((string)$xFil['intitule']);
                $filiereCode = trim((string)$xFil['code']);
                $anneeAccred = !empty($xFil['annee_accreditation']) ? (int)$xFil['annee_accreditation'] : null;
                $anneeFinAccred = !empty($xFil['annee_fin_accreditation']) ? (int)$xFil['annee_fin_accreditation'] : null;
                $niveauEtude = trim((string)$xFil['niveau_etude']);
                
                if (empty($filiereAlias) || empty($filiereIntitule)) {
                    continue;
                }

                $stmt = $this->pdo->prepare('SELECT id FROM filieres WHERE alias = ? AND deleted_at IS NULL');
                $stmt->execute([$filiereAlias]);
                $filiereId = $stmt->fetchColumn();

                if (!$filiereId) {
                    $filiereId = $this->creerFiliere([
                        'alias' => $filiereAlias,
                        'intitule' => $filiereIntitule,
                        'code_filiere' => $filiereCode ?: null,
                        'annee_accreditation' => $anneeAccred,
                        'annee_fin_accreditation' => $anneeFinAccred,
                        'niveau_etude' => $niveauEtude ?: null
                    ]);
                    $importedCount['filieres']++;
                } else {

                    $stmtUpdate = $this->pdo->prepare('UPDATE filieres SET intitule = ?, code_filiere = ?, annee_accreditation = ?, annee_fin_accreditation = ?, niveau_etude = ? WHERE id = ?');
                    $stmtUpdate->execute([$filiereIntitule, $filiereCode ?: null, $anneeAccred, $anneeFinAccred, $niveauEtude ?: null, $filiereId]);
                }

                foreach ($xFil->module as $xMod) {
                    $modCode = trim((string)$xMod['code']);
                    $modTitre = trim((string)$xMod['titre']);
                    $modNiveau = !empty($xMod['niveau']) ? (int)$xMod['niveau'] : 1;
                    $modSemestre = !empty($xMod['semestre']) ? (int)$xMod['semestre'] : 1;
                    $modType = trim((string)$xMod['type']) ?: 'Majeur';
                    $respNum = trim((string)$xMod['responsable_employe_num']);

                    if (empty($modCode) || empty($modTitre)) {
                        continue;
                    }

                    $respId = null;
                    if (!empty($respNum)) {
                        $stmt = $this->pdo->prepare('SELECT id FROM enseignants WHERE numero_employe = ? AND deleted_at IS NULL');
                        $stmt->execute([$respNum]);
                        $respId = $stmt->fetchColumn() ?: null;
                    }

                    $stmt = $this->pdo->prepare('SELECT id FROM modules WHERE code_module = ? AND deleted_at IS NULL');
                    $stmt->execute([$modCode]);
                    $moduleId = $stmt->fetchColumn();

                    if (!$moduleId) {
                        $moduleId = $this->creerModule([
                            'code_module' => $modCode,
                            'titre' => $modTitre,
                            'niveau' => $modNiveau,
                            'semestre' => $modSemestre,
                            'filiere_id' => $filiereId,
                            'type_module' => $modType,
                            'responsable_id' => $respId
                        ]);
                        $importedCount['modules']++;
                    } else {

                        $stmtUpdate = $this->pdo->prepare('UPDATE modules SET titre = ?, niveau = ?, semestre = ?, filiere_id = ?, type_module = ?, responsable_id = ? WHERE id = ?');
                        $stmtUpdate->execute([$modTitre, $modNiveau, $modSemestre, $filiereId, $modType, $respId, $moduleId]);
                    }

                    foreach ($xMod->element as $xEl) {
                        $elCode = trim((string)$xEl['code']);
                        $elTitre = trim((string)$xEl['titre']);
                        $elType = trim((string)$xEl['type']) ?: 'Cours';
                        $elVol = !empty($xEl['volume_horaire']) ? (int)$xEl['volume_horaire'] : 0;
                        $elVolCours = !empty($xEl['volume_cours']) ? (int)$xEl['volume_cours'] : 0;
                        $elVolTp = !empty($xEl['volume_tp']) ? (int)$xEl['volume_tp'] : 0;
                        $elVolTd = !empty($xEl['volume_td']) ? (int)$xEl['volume_td'] : 0;
                        $elEnsNum = trim((string)$xEl['enseignant_employe_num']);
                        $elEval = trim((string)$xEl['evaluation_type']) ?: 'Examen';

                        if (empty($elCode) || empty($elTitre)) {
                            continue;
                        }

                        $ensId = null;
                        if (!empty($elEnsNum)) {
                            $stmt = $this->pdo->prepare('SELECT id FROM enseignants WHERE numero_employe = ? AND deleted_at IS NULL');
                            $stmt->execute([$elEnsNum]);
                            $ensId = $stmt->fetchColumn() ?: null;
                        }

                        $stmt = $this->pdo->prepare('SELECT id FROM elements WHERE code_element = ? AND deleted_at IS NULL');
                        $stmt->execute([$elCode]);
                        $elementId = $stmt->fetchColumn();

                        if (!$elementId) {
                            $this->creerElement([
                                'code_element' => $elCode,
                                'titre' => $elTitre,
                                'module_id' => $moduleId,
                                'type_element' => $elType,
                                'volume_horaire' => $elVol,
                                'volume_cours' => $elVolCours,
                                'volume_tp' => $elVolTp,
                                'volume_td' => $elVolTd,
                                'enseignant_id' => $ensId,
                                'evaluation_type' => $elEval
                            ]);
                            $importedCount['elements']++;
                        } else {

                            $stmtUpdate = $this->pdo->prepare('UPDATE elements SET titre = ?, module_id = ?, type_element = ?, volume_horaire = ?, volume_cours = ?, volume_tp = ?, volume_td = ?, enseignant_id = ?, evaluation_type = ? WHERE id = ?');
                            $stmtUpdate->execute([$elTitre, $moduleId, $elType, $elVol, $elVolCours, $elVolTp, $elVolTd, $ensId, $elEval, $elementId]);
                        }
                    }
                }
            }

            $this->pdo->commit();
            return $importedCount;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function importerStructureCSV($filePath) {
        if (($handle = fopen($filePath, 'r')) === false) {
            throw new Exception("Impossible d'ouvrir le fichier CSV.");
        }

        $header = fgetcsv($handle, 1000, ";");
        if (!$header) {

            rewind($handle);
            $header = fgetcsv($handle, 1000, ",");
            $separator = ",";
        } else {
            $separator = ";";
        }

        $this->pdo->beginTransaction();
        try {
            $importedCount = ['filieres' => 0, 'modules' => 0, 'elements' => 0];
            
            while (($data = fgetcsv($handle, 1000, $separator)) !== false) {

                if (count($data) < 10 || empty(trim($data[0]))) {
                    continue;
                }
                

                if (strpos(strtolower($data[0]), 'filiere_alias') !== false || strpos(strtolower($data[0]), 'alias') !== false) {
                    continue;
                }

                $filiereAlias = trim($data[0]);
                $filiereIntitule = trim($data[1]);
                $filiereCode = trim($data[2] ?? '');
                $anneeAccred = !empty($data[3]) ? (int)$data[3] : null;
                $anneeFinAccred = !empty($data[4]) ? (int)$data[4] : null;
                
                $modCode = trim($data[5] ?? '');
                $modTitre = trim($data[6] ?? '');
                $modNiveau = !empty($data[7]) ? (int)$data[7] : 1;
                $modSemestre = !empty($data[8]) ? (int)$data[8] : 1;
                $modType = trim($data[9] ?? 'Majeur');
                
                $elCode = trim($data[10] ?? '');
                $elTitre = trim($data[11] ?? '');
                $elType = trim($data[12] ?? 'Cours');
                $elVol = !empty($data[13]) ? (int)$data[13] : 0;
                $elEnsNum = trim($data[14] ?? '');

                $stmt = $this->pdo->prepare('SELECT id FROM filieres WHERE alias = ? AND deleted_at IS NULL');
                $stmt->execute([$filiereAlias]);
                $filiereId = $stmt->fetchColumn();

                if (!$filiereId) {
                    $filiereId = $this->creerFiliere([
                        'alias' => $filiereAlias,
                        'intitule' => $filiereIntitule,
                        'code_filiere' => $filiereCode ?: null,
                        'annee_accreditation' => $anneeAccred,
                        'annee_fin_accreditation' => $anneeFinAccred,
                        'niveau_etude' => 'Bac+3'
                    ]);
                    $importedCount['filieres']++;
                } else {

                    $stmtUpdate = $this->pdo->prepare('UPDATE filieres SET intitule = ?, code_filiere = ?, annee_accreditation = ?, annee_fin_accreditation = ? WHERE id = ?');
                    $stmtUpdate->execute([$filiereIntitule, $filiereCode ?: null, $anneeAccred, $anneeFinAccred, $filiereId]);
                }

                $moduleId = null;
                if (!empty($modCode) && !empty($modTitre)) {
                    $stmt = $this->pdo->prepare('SELECT id FROM modules WHERE code_module = ? AND deleted_at IS NULL');
                    $stmt->execute([$modCode]);
                    $moduleId = $stmt->fetchColumn();

                    if (!$moduleId) {
                        $moduleId = $this->creerModule([
                            'code_module' => $modCode,
                            'titre' => $modTitre,
                            'niveau' => $modNiveau,
                            'semestre' => $modSemestre,
                            'filiere_id' => $filiereId,
                            'type_module' => $modType
                        ]);
                        $importedCount['modules']++;
                    } else {

                        $stmtUpdate = $this->pdo->prepare('UPDATE modules SET titre = ?, niveau = ?, semestre = ?, filiere_id = ?, type_module = ? WHERE id = ?');
                        $stmtUpdate->execute([$modTitre, $modNiveau, $modSemestre, $filiereId, $modType, $moduleId]);
                    }
                }

                if ($moduleId && !empty($elCode) && !empty($elTitre)) {

                    $ensId = null;
                    if (!empty($elEnsNum)) {
                        $stmt = $this->pdo->prepare('SELECT id FROM enseignants WHERE numero_employe = ? AND deleted_at IS NULL');
                        $stmt->execute([$elEnsNum]);
                        $ensId = $stmt->fetchColumn() ?: null;
                    }

                    $stmt = $this->pdo->prepare('SELECT id FROM elements WHERE code_element = ? AND deleted_at IS NULL');
                    $stmt->execute([$elCode]);
                    $elementId = $stmt->fetchColumn();

                    if (!$elementId) {
                        $this->creerElement([
                            'code_element' => $elCode,
                            'titre' => $elTitre,
                            'module_id' => $moduleId,
                            'type_element' => $elType,
                            'volume_horaire' => $elVol,
                            'volume_cours' => $elVol,
                            'volume_tp' => 0,
                            'volume_td' => 0,
                            'enseignant_id' => $ensId
                        ]);
                        $importedCount['elements']++;
                    } else {

                        $stmtUpdate = $this->pdo->prepare('UPDATE elements SET titre = ?, module_id = ?, type_element = ?, volume_horaire = ?, enseignant_id = ? WHERE id = ?');
                        $stmtUpdate->execute([$elTitre, $moduleId, $elType, $elVol, $ensId, $elementId]);
                    }
                }
            }

            fclose($handle);
            $this->pdo->commit();
            return $importedCount;
        } catch (Exception $e) {
            fclose($handle);
            $this->pdo->rollBack();
            throw $e;
        }
    }
}

?>
