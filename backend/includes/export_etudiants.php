<?php

session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/auth_helper.php';
require_once __DIR__ . '/EtudiantManager.php';

requireLogin();

if (!hasRole(['Administrateur', 'Enseignant'])) {
    http_response_code(403);
    die('Accès refusé.');
}

isSessionExpired();

$filtres = [];
if (!empty($_GET['filter_filiere'])) $filtres['filiere'] = $_GET['filter_filiere'];
if (!empty($_GET['filter_classe']))  $filtres['classe']  = $_GET['filter_classe'];
if (!empty($_GET['filter_niveau']))  $filtres['niveau']  = $_GET['filter_niveau'];
if (!empty($_GET['search']))         $filtres['search']  = $_GET['search'];

if (hasRole('Enseignant') && empty($filtres['classe'])) {

    try {
        $currentUser = getCurrentUser();
        $stmt = $pdo->prepare('SELECT id FROM enseignants WHERE utilisateur_id = ?');
        $stmt->execute([$currentUser['id']]);
        $teacher = $stmt->fetch();
        
        if ($teacher) {

            $stmt = $pdo->prepare('
                SELECT DISTINCT code_classe 
                FROM vue_elements_par_enseignant 
                WHERE enseignant_id = ?
            ');
            $stmt->execute([$teacher['id']]);
            $classesList = $stmt->fetchAll(PDO::FETCH_COLUMN);
        }
    } catch (Exception $e) {

    }
}

try {
    $etudiantManager = new EtudiantManager($pdo, $_SESSION['user_id']);
    $data = $etudiantManager->exporterCSV($filtres);
    

    $filenameParts = ['etudiants'];
    if (!empty($filtres['classe'])) $filenameParts[] = $filtres['classe'];
    if (!empty($filtres['filiere'])) $filenameParts[] = $filtres['filiere'];
    $filenameParts[] = date('Y-m-d_His');
    $filename = implode('_', $filenameParts) . '.csv';
    

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    

    echo "\xEF\xBB\xBF";
    

    $output = fopen('php://output', 'w');
    

    fputcsv($output, [
        'Nom (FR)',
        'Prénom (FR)',
        'Nom (AR)',
        'Prénom (AR)',
        'Code MASSAR',
        'CIN',
        'Email',
        'Téléphone',
        'Date de Naissance',
        'Niveau',
        'Filière',
        'Classe',
        'Adresse'
    ], ';');
    

    foreach ($data as $row) {
        fputcsv($output, [
            $row['nom_fr'],
            $row['prenom_fr'],
            $row['nom_ar'] ?? '',
            $row['prenom_ar'] ?? '',
            $row['massar_id'],
            $row['cin'],
            $row['email'],
            $row['telephone'],
            $row['date_naissance_fmt'],
            $row['niveau_actuel'],
            $row['filiere'] ?? '',
            $row['classe'] ?? '',
            $row['adresse_contact'] ?? ''
        ], ';');
    }
    
    fclose($output);
    
} catch (Exception $e) {
    http_response_code(500);
    die('Erreur lors de l\'export : ' . $e->getMessage());
}
?>
