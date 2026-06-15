<?php

class AbsenceManager {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    
    public function getConfig($key, $default = null) {
        try {
            $stmt = $this->pdo->prepare('SELECT valeur FROM app_config WHERE cle = ?');
            $stmt->execute([$key]);
            $val = $stmt->fetchColumn();
            return $val !== false ? $val : $default;
        } catch (Exception $e) {
            return $default;
        }
    }

    
    public function sendNotification($user_id, $type, $title, $message, $link = null) {
        try {
            $stmt = $this->pdo->prepare('
                INSERT INTO notifications (utilisateur_id, type, titre, message, lien, lue, created_at)
                VALUES (?, ?, ?, ?, ?, 0, NOW())
            ');
            return $stmt->execute([$user_id, $type, $title, $message, $link]);
        } catch (Exception $e) {
            return false;
        }
    }

    
    public function getUnreadNotifications($user_id) {
        try {
            $stmt = $this->pdo->prepare('
                SELECT * FROM notifications 
                WHERE utilisateur_id = ? AND lue = 0 
                ORDER BY created_at DESC
            ');
            $stmt->execute([$user_id]);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            return [];
        }
    }

    
    public function markNotificationsRead($user_id) {
        try {
            $stmt = $this->pdo->prepare('UPDATE notifications SET lue = 1 WHERE utilisateur_id = ?');
            return $stmt->execute([$user_id]);
        } catch (Exception $e) {
            return false;
        }
    }

    
    public function canCancelAbsence($absence_id, $enseignant_id = null) {
        try {
            $stmt = $this->pdo->prepare('SELECT date_heure, enseignant_id, etat FROM absences WHERE id = ?');
            $stmt->execute([$absence_id]);
            $absence = $stmt->fetch();
            if (!$absence || $absence['etat'] === 'annulee') {
                return false;
            }

            if ($enseignant_id !== null && (int)$absence['enseignant_id'] !== (int)$enseignant_id) {
                return false;
            }

            $seuil_heures = (int)$this->getConfig('seuil_annulation_heures', '24');
            $absence_time = strtotime($absence['date_heure']);
            $diff_heures = (time() - $absence_time) / 3600;

            return $diff_heures <= $seuil_heures;
        } catch (Exception $e) {
            return false;
        }
    }

    
    public function cancelAbsence($absence_id, $user_id, $user_role) {
        try {
            $teacher_id = null;
            if ($user_role === 'Enseignant') {
                $stmt = $this->pdo->prepare('SELECT id FROM enseignants WHERE utilisateur_id = ?');
                $stmt->execute([$user_id]);
                $teacher = $stmt->fetch();
                if (!$teacher) {
                    return false;
                }
                $teacher_id = $teacher['id'];
                if (!$this->canCancelAbsence($absence_id, $teacher_id)) {
                    return false;
                }
            } elseif ($user_role !== 'Administrateur') {
                return false;
            }

            $stmt = $this->pdo->prepare('UPDATE absences SET etat = "annulee" WHERE id = ?');
            return $stmt->execute([$absence_id]);
        } catch (Exception $e) {
            return false;
        }
    }

    
    public function getAbsencesByStudent($etudiant_id, $annee_academique = null) {
        try {
            $sql = '
                SELECT a.*, el.titre as element_titre, el.code_element,
                       ens.nom as enseignant_nom, ens.prenom as enseignant_prenom
                FROM absences a
                LEFT JOIN elements el ON a.element_id = el.id
                LEFT JOIN enseignants ens ON a.enseignant_id = ens.id
                WHERE a.etudiant_id = ?
            ';
            $params = [$etudiant_id];

            if ($annee_academique !== null) {
                $sql .= ' AND a.annee_academique = ?';
                $params[] = $annee_academique;
            }

            $sql .= ' ORDER BY a.date_heure DESC';

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            return [];
        }
    }

    
    public function getAcademicYears() {
        try {
            $stmt = $this->pdo->query('
                SELECT DISTINCT annee_academique FROM absences 
                UNION 
                SELECT DISTINCT annee_academique FROM classe_module_relation
                ORDER BY annee_academique DESC
            ');
            $years = $stmt->fetchAll(PDO::FETCH_COLUMN);
            $current = date('Y') . '-' . (date('Y') + 1);
            if (!in_array($current, $years)) {
                array_unshift($years, $current);
            }
            return array_filter($years);
        } catch (Exception $e) {
            return [date('Y') . '-' . (date('Y') + 1)];
        }
    }

    
    public function getWarnings($etudiant_id, $annee_academique = null) {
        try {
            if ($annee_academique === null) {
                $annee_academique = date('Y') . '-' . (date('Y') + 1);
            }

            $seuil = (int)$this->getConfig('seuil_avertissement_absences', '3');

            $stmt = $this->pdo->prepare('
                SELECT el.id as element_id, el.titre as element_titre, el.code_element,
                       COUNT(a.id) as total_absences
                FROM absences a
                JOIN elements el ON a.element_id = el.id
                WHERE a.etudiant_id = ? 
                  AND a.annee_academique = ? 
                  AND a.etat != "annulee"
                GROUP BY el.id
                HAVING total_absences >= ?
            ');
            $stmt->execute([$etudiant_id, $annee_academique, $seuil]);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            return [];
        }
    }

    
    public function createPermissionRequest($etudiant_id, $enseignant_id, $element_id, $date_seance, $message) {
        try {
            $stmt = $this->pdo->prepare('
                INSERT INTO demandes_permission (etudiant_id, enseignant_id, element_id, date_seance, message, statut, created_at)
                VALUES (?, ?, ?, ?, ?, "en_attente", NOW())
            ');
            $res = $stmt->execute([$etudiant_id, $enseignant_id, $element_id, $date_seance, $message]);
            if ($res) {

                $stmtUser = $this->pdo->prepare('SELECT utilisateur_id FROM enseignants WHERE id = ?');
                $stmtUser->execute([$enseignant_id]);
                $teacherUserId = $stmtUser->fetchColumn();
                if ($teacherUserId) {

                    $stmtEtud = $this->pdo->prepare('SELECT nom_fr, prenom_fr FROM etudiants WHERE id = ?');
                    $stmtEtud->execute([$etudiant_id]);
                    $etud = $stmtEtud->fetch();
                    $student_name = $etud ? ($etud['prenom_fr'] . ' ' . $etud['nom_fr']) : 'Un étudiant';
                    
                    $this->sendNotification(
                        $teacherUserId,
                        'permission',
                        'Nouvelle demande de permission',
                        "$student_name a demandé une permission pour la séance du $date_seance.",
                        'demandes.php'
                    );
                }
            }
            return $res;
        } catch (Exception $e) {
            return false;
        }
    }

    
    public function getPermissionsForStudent($etudiant_id) {
        try {
            $stmt = $this->pdo->prepare('
                SELECT dp.*, el.titre as element_titre, el.code_element,
                       ens.nom as enseignant_nom, ens.prenom as enseignant_prenom
                FROM demandes_permission dp
                LEFT JOIN elements el ON dp.element_id = el.id
                LEFT JOIN enseignants ens ON dp.enseignant_id = ens.id
                WHERE dp.etudiant_id = ?
                ORDER BY dp.created_at DESC
            ');
            $stmt->execute([$etudiant_id]);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            return [];
        }
    }

    
    public function getPermissionsForTeacher($enseignant_id) {
        try {
            $stmt = $this->pdo->prepare('
                SELECT dp.*, el.titre as element_titre, el.code_element,
                       et.nom_fr as etudiant_nom, et.prenom_fr as etudiant_prenom, et.massar_id
                FROM demandes_permission dp
                LEFT JOIN elements el ON dp.element_id = el.id
                LEFT JOIN etudiants et ON dp.etudiant_id = et.id
                WHERE dp.enseignant_id = ?
                ORDER BY dp.created_at DESC
            ');
            $stmt->execute([$enseignant_id]);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            return [];
        }
    }

    
    public function respondToPermissionRequest($permission_id, $status, $response_text, $teacher_id) {
        try {

            $stmt = $this->pdo->prepare('SELECT * FROM demandes_permission WHERE id = ? AND enseignant_id = ?');
            $stmt->execute([$permission_id, $teacher_id]);
            $request = $stmt->fetch();
            if (!$request) return false;

            $stmtUpdate = $this->pdo->prepare('
                UPDATE demandes_permission 
                SET statut = ?, reponse = ?, updated_at = NOW()
                WHERE id = ?
            ');
            $res = $stmtUpdate->execute([$status, $response_text, $permission_id]);
            
            if ($res) {

                $stmtUser = $this->pdo->prepare('SELECT utilisateur_id FROM etudiants WHERE id = ?');
                $stmtUser->execute([$request['etudiant_id']]);
                $studentUserId = $stmtUser->fetchColumn();
                if ($studentUserId) {
                    $status_fr = $status === 'approuvee' ? 'approuvée' : 'refusée';
                    $this->sendNotification(
                        $studentUserId,
                        'permission',
                        "Demande de permission $status_fr",
                        "Votre demande de permission pour la séance du {$request['date_seance']} a été $status_fr par l'enseignant.",
                        'absences.php'
                    );
                }
            }
            return $res;
        } catch (Exception $e) {
            return false;
        }
    }

    
    public function createReclamation($absence_id, $etudiant_id, $message) {
        try {

            $stmtCheck = $this->pdo->prepare('SELECT id FROM reclamations WHERE absence_id = ? AND etudiant_id = ?');
            $stmtCheck->execute([$absence_id, $etudiant_id]);
            if ($stmtCheck->fetchColumn()) {
                return false; 
            }

            $stmt = $this->pdo->prepare('
                INSERT INTO reclamations (absence_id, etudiant_id, message, statut, created_at)
                VALUES (?, ?, ?, "en_attente", NOW())
            ');
            $res = $stmt->execute([$absence_id, $etudiant_id, $message]);
            if ($res) {

                $stmtAdmins = $this->pdo->query('SELECT id FROM utilisateurs WHERE role = "Administrateur" AND enabled = 1');
                $admins = $stmtAdmins->fetchAll(PDO::FETCH_COLUMN);
                
                $stmtEtud = $this->pdo->prepare('SELECT nom_fr, prenom_fr FROM etudiants WHERE id = ?');
                $stmtEtud->execute([$etudiant_id]);
                $etud = $stmtEtud->fetch();
                $student_name = $etud ? ($etud['prenom_fr'] . ' ' . $etud['nom_fr']) : 'Un étudiant';

                foreach ($admins as $admin_user_id) {
                    $this->sendNotification(
                        $admin_user_id,
                        'reclamation',
                        'Nouvelle réclamation d\'absence',
                        "$student_name a soumis une réclamation concernant une absence.",
                        'absences.php'
                    );
                }
            }
            return $res;
        } catch (Exception $e) {
            return false;
        }
    }

    
    public function getReclamationsForStudent($etudiant_id) {
        try {
            $stmt = $this->pdo->prepare('
                SELECT r.*, a.date_heure, a.type_seance, el.titre as element_titre
                FROM reclamations r
                JOIN absences a ON r.absence_id = a.id
                LEFT JOIN elements el ON a.element_id = el.id
                WHERE r.etudiant_id = ?
                ORDER BY r.created_at DESC
            ');
            $stmt->execute([$etudiant_id]);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            return [];
        }
    }

    
    public function getAllReclamations() {
        try {
            $stmt = $this->pdo->query('
                SELECT r.*, 
                       a.date_heure, a.type_seance, a.etat as absence_etat, a.justificatif_path,
                       el.titre as element_titre, el.code_element,
                       et.nom_fr as etudiant_nom, et.prenom_fr as etudiant_prenom, et.massar_id, et.cin, et.classe
                FROM reclamations r
                JOIN absences a ON r.absence_id = a.id
                LEFT JOIN elements el ON a.element_id = el.id
                JOIN etudiants et ON r.etudiant_id = et.id
                ORDER BY r.statut = "en_attente" DESC, r.created_at DESC
            ');
            return $stmt->fetchAll();
        } catch (Exception $e) {
            return [];
        }
    }

    
    public function respondToReclamation($reclamation_id, $status, $response_text, $admin_id) {
        try {
            $stmt = $this->pdo->prepare('SELECT * FROM reclamations WHERE id = ?');
            $stmt->execute([$reclamation_id]);
            $reclamation = $stmt->fetch();
            if (!$reclamation) return false;

            $stmtUpdate = $this->pdo->prepare('
                UPDATE reclamations 
                SET statut = ?, reponse_admin = ?, admin_id = ?, updated_at = NOW()
                WHERE id = ?
            ');
            $res = $stmtUpdate->execute([$status, $response_text, $admin_id, $reclamation_id]);
            
            if ($res) {

                

                $stmtUser = $this->pdo->prepare('SELECT utilisateur_id FROM etudiants WHERE id = ?');
                $stmtUser->execute([$reclamation['etudiant_id']]);
                $studentUserId = $stmtUser->fetchColumn();
                if ($studentUserId) {
                    $status_fr = $status === 'traitee' ? 'acceptée' : 'refusée';
                    $this->sendNotification(
                        $studentUserId,
                        'reclamation',
                        "Réclamation d'absence $status_fr",
                        "Votre réclamation pour l'absence concernée a été $status_fr. Réponse de l'admin: $response_text",
                        'absences.php'
                    );
                }
            }
            return $res;
        } catch (Exception $e) {
            return false;
        }
    }
}
