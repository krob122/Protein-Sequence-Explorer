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
        $output_path = __DIR__ . '/outputs/analysis_' . $analysis_id;

        if (!is_dir($output_path)) {
            mkdir($output_path, 0777, true);
        }

        $filtered_fasta = $output_path . '/filtered.fasta';
        $alignment_file = $output_path . '/aligned.aln';
        $alignment_fasta = $output_path . '/aligned.fasta';
        $conservation = $output_path . '/conservation';
        $conservation_plot = $output_path . '/conservation.1.png';

        if (file_exists($filtered_fasta)) {
            $clustal = 'clustalo -i ' . escapeshellarg($filtered_fasta) .
                       ' -o ' . escapeshellarg($alignment_file) .
                       ' --outfmt=clu --force 2>&1';

            $command_output = shell_exec($clustal);

            $clustal_align = 'clustalo -i ' . escapeshellarg($filtered_fasta) .
                             ' -o ' . escapeshellarg($alignment_fasta) .
                             ' --outfmt=fasta --force 2>&1';

            $command_output .= "\n" . shell_exec($clustal_align);

            if (file_exists($alignment_file) && file_exists($alignment_fasta)) {
                $message = 'Alignment completed successfully.';

                $lines = file($alignment_fasta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                $sequence = '';

                foreach ($lines as $line) {
                    if (!str_starts_with($line, '>')) {
                        $sequence .= trim($line);
                    } elseif ($sequence !== '') {
                        break;
                    }
                }

                if ($sequence !== '') {
                    $alignment_length = strlen($sequence);
                }

                $plotcon = 'plotcon -sequences ' . escapeshellarg($alignment_fasta) .
                           ' -winsize 4 -graph png -goutfile ' . escapeshellarg($conservation) .
                           ' -auto 2>&1';

                $plotcon_output = shell_exec($plotcon);

                if (file_exists($conservation_plot)) {
                    $message .= ' Conservation plot created';
                } else {
                    $message .= ' Conservation plot failed';
                }

                $checkexist = $pdo->prepare('SELECT * FROM alignment_output WHERE analysis_id = ?');
                $checkexist->execute([$analysis_id]);
                $existing = $checkexist->fetch();

                if ($existing) {
                    $update = $pdo->prepare('
                        UPDATE alignment_output
                        SET 
                            filtered_fasta_path = ?, 
                            alignment_file_path = ?, 
                            aligned_fasta_path = ?, 
                            alignment_length = ?,
                            conservation_plot_path = ?
                        WHERE analysis_id = ?
                    ');
                    $update->execute([
                        $filtered_fasta,
                        $alignment_file,
                        $alignment_fasta,
                        $alignment_length,
                        $conservation_plot,
                        $analysis_id
                    ]);
                } else {
                    $insert = $pdo->prepare('
                        INSERT INTO alignment_output
                        (analysis_id, filtered_fasta_path, alignment_file_path, aligned_fasta_path, alignment_length, conservation_plot_path)
                        VALUES (?, ?, ?, ?, ?, ?)
                    ');
                    $insert->execute([
                        $analysis_id,
                        $filtered_fasta,
                        $alignment_file,
                        $alignment_fasta,
                        $alignment_length,
                        $conservation_plot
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

<?php if (!empty($alignment_length)): ?>
    <p><strong>Alignment length:</strong> <?php echo htmlspecialchars($alignment_length); ?></p>
<?php endif; ?>

<?php if (!empty($plotcon_output)): ?>
    <h2>Plotcon Output</h2>
    <pre><?php echo htmlspecialchars($plotcon_output); ?></pre>
<?php endif; ?>

<?php
$web_conservation_plot = '';

if (isset($conservation_plot) && file_exists($conservation_plot)) {
    $web_conservation_plot = 'outputs/analysis_' . urlencode($analysis_id) . '/' . basename($conservation_plot);
}
?>

<?php if ($web_conservation_plot !== ''): ?>
    <h2>Conservation Plot</h2>
    <img src="<?php echo htmlspecialchars($web_conservation_plot); ?>" alt="Conservation plot">
<?php endif; ?>

<?php if (isset($alignment_file) && file_exists($alignment_file)): ?>
    <h2>Alignment File Path</h2>
    <p><?php echo htmlspecialchars($alignment_file); ?></p>

    <h2>Alignment Preview</h2>
    <pre><?php echo htmlspecialchars(file_get_contents($alignment_file)); ?></pre>
<?php endif; ?>

<p>
    <a href="add_analyses.php?analysis_id=<?php echo urlencode($analysis_id); ?>">
        Run additional analyses
    </a>
</p>

</body>
</html>
