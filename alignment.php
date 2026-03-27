<?php
require_once 'db_connect.php';
require_once 'login.php';

$row = null;
$output_row = null;
$message = '';

if (isset($_GET['analysis_id']) && is_numeric($_GET['analysis_id'])) {
    $analysis_id = (int) $_GET['analysis_id'];
    
    $stmt = $pdo->prepare('SELECT * FROM analyses WHERE analysis_id = ?');
    $stmt->execute([$analysis_id]);
    $row = $stmt->fetch();
    
    if ($row) {
        $output_path = 'outputs/analysis_' . $analysis_id;
        if (!is_dir($output_path)) {
            mkdir($output_path, 0777, true);
        }
        
        $filtered_fasta = $output_path . '/filtered.fasta';
        $alignment_fasta = $output_path . '/aligned.fasta';
        $alignment_file = $output_path . '/aligned.aln';
        
        if (file_exists($filtered_fasta)) {
            $command = 'clustalo -i ' . escapeshellarg($filtered_fasta) .
                        ' -o ' . escapeshellarg($alignment_file) .
                        ' --outfmt=clu --force 2>&1';
                        
            $command_output = shell_exec($command);
            
            if (file_exists($alignment_file)) {
                $message = "Alignment completed successfully.";
                
                $checkexist = $pdo->prepare('SELECT * FROM alignment_output WHERE analysis_id = ?');
                $checkexist->execute([$analysis_id]);
                $existing = $checkexist->fetch();
                
                if ($existing) {
                    $update = $pdo->prepare('
                        UPDATE alignment_output
                        SET filtered_fasta_path = ?, alignment_file_path = ?, status = ?
                        WHERE analysis_id = ?
                    ');
                    $update->execute([
                        $filtered_fasta,
                        $alignment_file,
                        'aligned',
                        $analysis_id
                    ]);
                } else {
                    $insert = $pdo->prepare('
                        INSERT INTO alignment_output
                        (analysis_id, filtered_fasta_path, alignment_file_path)
                        VALUES (?, ?, ?)
                    ');
                    $insert->execute([
                        $analysis_id,
                        $filtered_fasta,
                        $alignment_file,
                    ]);
                }
                
            } else {
                $message = 'Alignment failed. No file created';
                
            }
        } else {
            $message = 'Filtered FASTA file not found';
        }
    } else {
        $message = 'No analysis found';
        }
    } else {
        $message = 'Invalid analysis_id';
    }

?>
<!DOCTYPE html>
<html>
<head>
    <title>Run Analysis</title>
</head>
<body>

<?php include 'menuf.php'; ?>

<h1>Run Analysis</h1>

<?php if ($row): ?>
    <p><strong>Protein family:</strong> <?php echo htmlspecialchars($row['protein_family']); ?></p>
    <p><strong>Taxonomic group:</strong> <?php echo htmlspecialchars($row['taxonomic_group']); ?></p> 
<?php endif; ?>

<p><strong>Status:</strong> <?php echo htmlspecialchars($message); ?></p>

<?php if (!empty($command_output)): ?>
    <h2>Command Output</h2>
    <pre><?php echo htmlspecialchars($command_output); ?></pre>
<?php endif; ?>

<?php if (isset($alignment_file) && file_exists($alignment_file)): ?>
    <h2>Alignment File Path</h2>
    <p><?php echo htmlspecialchars($alignment_file); ?></p>

    <h2>Alignment Preview</h2>
    <pre><?php echo htmlspecialchars(file_get_contents($alignment_file)); ?></pre>
<?php endif; ?>

</body>
</html>
