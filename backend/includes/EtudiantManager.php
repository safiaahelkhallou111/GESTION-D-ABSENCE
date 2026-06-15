<?php

class EtudiantManager {
    
    private $pdo;
    private $admin_id;
    private $adresse_ip;
    private $user_agent;
    
    public function __construct($pdo, $admin_id, $adresse_ip = null, $user_agent = null) {
        $this->pdo = $pdo;
        $this->admin_id = $admin_id;
        $this->adresse_ip = $adresse_ip ?? ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
        $this->user_agent = $user_agent ?? ($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown');
    }
    
    
    public function creer($donnees, $raison = '') {
        $this->pdo->beginTransaction();
        
        try {

            $this->validerDonnees($donnees);
            

            $stmt = $this->pdo->prepare('
                INSERT INTO etudiants (
                    utilisateur_id, nom_fr, prenom_fr, nom_ar, prenom_ar,
                    massar_id, cin, email, telephone, date_naissance,
                    niveau_actuel, filiere, classe, date_inscription, adresse_contact
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            
            $stmt->execute([
                $donnees['utilisateur_id'] ?? null,
                $donnees['nom_fr'],
                $donnees['prenom_fr'],
                $donnees['nom_ar'] ?? null,
                $donnees['prenom_ar'] ?? null,
                $donnees['massar_id'],
                $donnees['cin'],
                $donnees['email'],
                $donnees['telephone'],
                $donnees['date_naissance'],
                $donnees['niveau_actuel'],
                $donnees['filiere'] ?? null,
                $donnees['classe'] ?? null,
                $donnees['date_inscription'] ?? date('Y-m-d'),
                $donnees['adresse_contact'] ?? null,
            ]);
            
            $etudiant_id = $this->pdo->lastInsertId();
            

            $this->enregistrerModification(
                $etudiant_id,
                'status',
                null,
                'active',
                'create',
                $raison
            );
            
            $this->pdo->commit();
            
            return $etudiant_id;
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
    
    
    public function modifier($etudiant_id, $donnees, $raison = '') {
        $this->pdo->beginTransaction();
        
        try {

            $stmt = $this->pdo->prepare('SELECT * FROM etudiants WHERE id = ?');
            $stmt->execute([$etudiant_id]);
            $etudiant_actuel = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$etudiant_actuel) {
                throw new Exception("Étudiant non trouvé");
            }
            

            $this->validerDonnees($donnees, true);
            

            $champs_a_mettre_a_jour = [];
            $modifications = [];
            
            foreach ($donnees as $champ => $nouvelle_valeur) {
                if (isset($etudiant_actuel[$champ])) {
                    $ancienne_valeur = $etudiant_actuel[$champ];
                    

                    if ($ancienne_valeur != $nouvelle_valeur) {
                        $champs_a_mettre_a_jour[] = "$champ = ?";
                        $modifications[] = [
                            'champ' => $champ,
                            'ancienne' => $ancienne_valeur,
                            'nouvelle' => $nouvelle_valeur
                        ];
                    }
                }
            }
            

            if (!empty($champs_a_mettre_a_jour)) {
                $sql = 'UPDATE etudiants SET ' . implode(', ', $champs_a_mettre_a_jour) 
                       . ', updated_at = NOW() WHERE id = ?';
                
                $valeurs = array_values($donnees);
                $valeurs[] = $etudiant_id;
                
                $stmt = $this->pdo->prepare($sql);
                $stmt->execute($valeurs);
                

                foreach ($modifications as $mod) {
                    $this->enregistrerModification(
                        $etudiant_id,
                        $mod['champ'],
                        $mod['ancienne'],
                        $mod['nouvelle'],
                        'update',
                        $raison
                    );
                }
            }
            
            $this->pdo->commit();
            return true;
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
    
    
    public function supprimer($etudiant_id, $raison = '') {
        try {

            $stmt = $this->pdo->prepare('
                CALL sp_soft_delete_etudiant(?, ?, ?, ?, ?)
            ');
            
            $stmt->execute([
                $this->admin_id,
                $etudiant_id,
                $this->adresse_ip,
                $this->user_agent,
                $raison
            ]);
            
            return true;
            
        } catch (Exception $e) {
            throw $e;
        }
    }
    
    
    public function restaurer($etudiant_id, $raison = '') {
        try {

            $stmt = $this->pdo->prepare('
                CALL sp_restore_etudiant(?, ?, ?, ?, ?)
            ');
            
            $stmt->execute([
                $this->admin_id,
                $etudiant_id,
                $this->adresse_ip,
                $this->user_agent,
                $raison
            ]);
            
            return true;
            
        } catch (Exception $e) {
            throw $e;
        }
    }
    
    
    public function obtenir($etudiant_id, $inclure_supprimes = false) {
        $sql = 'SELECT * FROM etudiants WHERE id = ?';
        
        if (!$inclure_supprimes) {
            $sql .= ' AND deleted_at IS NULL';
        }
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$etudiant_id]);
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    
    public function lister($filtres = []) {
        $sql = 'SELECT * FROM vue_etudiants_actifs WHERE 1=1';
        $params = [];
        
        if (isset($filtres['filiere'])) {
            $sql .= ' AND filiere = ?';
            $params[] = $filtres['filiere'];
        }
        
        if (isset($filtres['niveau'])) {
            $sql .= ' AND niveau_actuel = ?';
            $params[] = $filtres['niveau'];
        }
        
        if (isset($filtres['classe'])) {
            $sql .= ' AND classe = ?';
            $params[] = $filtres['classe'];
        }
        
        if (isset($filtres['search'])) {
            $search = '%' . $filtres['search'] . '%';
            $sql .= ' AND (nom_complet_fr LIKE ? OR email LIKE ? OR massar_id LIKE ?)';
            $params = array_merge($params, [$search, $search, $search]);
        }
        
        $sql .= ' ORDER BY nom_fr, prenom_fr';
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    
    public function obtenirHistorique($etudiant_id) {
        $stmt = $this->pdo->prepare('
            SELECT * FROM vue_historique_modifications_etudiants 
            WHERE etudiant_id = ? 
            ORDER BY date_action DESC
        ');
        
        $stmt->execute([$etudiant_id]);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    
    private function enregistrerModification($etudiant_id, $champ, $ancienne_valeur, $nouvelle_valeur, $type_modification, $raison = '') {
        $stmt = $this->pdo->prepare('
            CALL sp_enregistrer_modification_etudiant(?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        
        $stmt->execute([
            $this->admin_id,
            $etudiant_id,
            $champ,
            $ancienne_valeur !== null ? json_encode($ancienne_valeur) : null,
            $nouvelle_valeur !== null ? json_encode($nouvelle_valeur) : null,
            $type_modification,
            $this->adresse_ip,
            $this->user_agent,
            $raison
        ]);
    }
    
    
    public function recherchePhonetiqueParNom($nom, $inclure_supprimes = false) {
        $sql = '
            SELECT e.*, u.login as user_login,
                CASE 
                    WHEN LOWER(e.nom_fr) = LOWER(?) OR LOWER(e.prenom_fr) = LOWER(?) THEN 100
                    WHEN LOWER(e.nom_fr) LIKE LOWER(?) OR LOWER(e.prenom_fr) LIKE LOWER(?) THEN 80
                    WHEN SOUNDEX(e.nom_fr) = SOUNDEX(?) OR SOUNDEX(e.prenom_fr) = SOUNDEX(?) THEN 60
                    WHEN SOUNDEX(CONCAT(e.prenom_fr, " ", e.nom_fr)) = SOUNDEX(?) THEN 50
                    ELSE 30
                END as score_pertinence
            FROM etudiants e
            LEFT JOIN utilisateurs u ON e.utilisateur_id = u.id
            WHERE (
                SOUNDEX(e.nom_fr) = SOUNDEX(?)
                OR SOUNDEX(e.prenom_fr) = SOUNDEX(?)
                OR SOUNDEX(CONCAT(e.prenom_fr, " ", e.nom_fr)) = SOUNDEX(?)
                OR LOWER(e.nom_fr) LIKE LOWER(?)
                OR LOWER(e.prenom_fr) LIKE LOWER(?)
            )
        ';
        
        if (!$inclure_supprimes) {
            $sql .= ' AND e.deleted_at IS NULL';
        }
        
        $sql .= ' ORDER BY score_pertinence DESC, e.nom_fr, e.prenom_fr';
        
        $like = '%' . $nom . '%';
        $params = [
            $nom, $nom,           
            $like, $like,         
            $nom, $nom,           
            $nom,                 
            $nom, $nom, $nom,     
            $like, $like          
        ];
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    
    public function rechercherParIdentifiant($identifiant, $inclure_supprimes = false) {
        $sql = '
            SELECT e.*, u.login as user_login
            FROM etudiants e
            LEFT JOIN utilisateurs u ON e.utilisateur_id = u.id
            WHERE (
                e.massar_id LIKE ?
                OR e.cin LIKE ?
            )
        ';
        
        if (!$inclure_supprimes) {
            $sql .= ' AND e.deleted_at IS NULL';
        }
        
        $sql .= ' ORDER BY e.nom_fr, e.prenom_fr';
        
        $like = '%' . $identifiant . '%';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$like, $like]);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    
    public function listerSupprimes() {
        $sql = '
            SELECT e.*, u.login as user_login
            FROM etudiants e
            LEFT JOIN utilisateurs u ON e.utilisateur_id = u.id
            WHERE e.deleted_at IS NOT NULL
            ORDER BY e.deleted_at DESC
        ';
        
        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    
    public function exporterCSV($filtres = []) {
        $sql = '
            SELECT 
                e.nom_fr, e.prenom_fr, e.nom_ar, e.prenom_ar,
                e.massar_id, e.cin, e.email, e.telephone,
                DATE_FORMAT(e.date_naissance, "%d/%m/%Y") as date_naissance_fmt,
                e.niveau_actuel, e.filiere, e.classe, e.adresse_contact
            FROM etudiants e
            WHERE e.deleted_at IS NULL
        ';
        $params = [];
        
        if (!empty($filtres['filiere'])) {
            $sql .= ' AND e.filiere = ?';
            $params[] = $filtres['filiere'];
        }
        if (!empty($filtres['classe'])) {
            $sql .= ' AND e.classe = ?';
            $params[] = $filtres['classe'];
        }
        if (!empty($filtres['niveau'])) {
            $sql .= ' AND e.niveau_actuel = ?';
            $params[] = $filtres['niveau'];
        }
        if (!empty($filtres['search'])) {
            $search = '%' . $filtres['search'] . '%';
            $sql .= ' AND (e.nom_fr LIKE ? OR e.prenom_fr LIKE ? OR e.massar_id LIKE ? OR e.cin LIKE ?)';
            $params = array_merge($params, [$search, $search, $search, $search]);
        }
        
        $sql .= ' ORDER BY e.classe, e.nom_fr, e.prenom_fr';
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    
    public function statistiquesParClasse() {
        $sql = '
            SELECT 
                COALESCE(e.classe, "Non affecté") as classe,
                COALESCE(e.filiere, "Non affecté") as filiere,
                COUNT(*) as total_etudiants,
                SUM(CASE WHEN e.niveau_actuel = "1ère année" THEN 1 ELSE 0 END) as annee_1,
                SUM(CASE WHEN e.niveau_actuel = "2ème année" THEN 1 ELSE 0 END) as annee_2,
                SUM(CASE WHEN e.niveau_actuel = "3ème année" THEN 1 ELSE 0 END) as annee_3,
                COUNT(DISTINCT e.filiere) as nb_filieres
            FROM etudiants e
            WHERE e.deleted_at IS NULL
            GROUP BY e.classe, e.filiere
            ORDER BY e.filiere, e.classe
        ';
        
        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    
    public function statistiquesGlobales() {
        $stats = [];
        

        $stmt = $this->pdo->query('SELECT COUNT(*) as total FROM etudiants WHERE deleted_at IS NULL');
        $stats['total_actifs'] = $stmt->fetch()['total'];
        

        $stmt = $this->pdo->query('SELECT COUNT(*) as total FROM etudiants WHERE deleted_at IS NOT NULL');
        $stats['total_archives'] = $stmt->fetch()['total'];
        

        $stmt = $this->pdo->query('
            SELECT niveau_actuel, COUNT(*) as total 
            FROM etudiants WHERE deleted_at IS NULL 
            GROUP BY niveau_actuel ORDER BY niveau_actuel
        ');
        $stats['par_niveau'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        

        $stmt = $this->pdo->query('
            SELECT COALESCE(filiere, "Non affecté") as filiere, COUNT(*) as total 
            FROM etudiants WHERE deleted_at IS NULL 
            GROUP BY filiere ORDER BY total DESC
        ');
        $stats['par_filiere'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        

        $stmt = $this->pdo->query('
            SELECT COUNT(DISTINCT classe) as total 
            FROM etudiants WHERE deleted_at IS NULL AND classe IS NOT NULL
        ');
        $stats['nb_classes'] = $stmt->fetch()['total'];
        
        return $stats;
    }
    
    
    private function validerDonnees(&$donnees, $partielle = false) {
        $required = ['nom_fr', 'prenom_fr', 'massar_id', 'cin', 'email', 'telephone', 'date_naissance', 'niveau_actuel'];
        
        if (!$partielle) {
            foreach ($required as $champ) {
                if (empty($donnees[$champ])) {
                    throw new Exception("Le champ '$champ' est obligatoire");
                }
            }
        }
        

        if (isset($donnees['email']) && !filter_var($donnees['email'], FILTER_VALIDATE_EMAIL)) {
            throw new Exception("L'email n'est pas valide");
        }
        

        if (isset($donnees['date_naissance'])) {
            if (!$this->validerDate($donnees['date_naissance'])) {
                throw new Exception("La date de naissance n'est pas valide");
            }
        }
        

        if (isset($donnees['massar_id']) && !preg_match('/^[0-9]+$/', $donnees['massar_id'])) {
            throw new Exception("Le MASSAR doit contenir uniquement des chiffres");
        }
    }
    
    
    private function validerDate($date) {
        $d = DateTime::createFromFormat('Y-m-d', $date);
        return $d && $d->format('Y-m-d') === $date;
    }
}

?>
