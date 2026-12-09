<?php
// backup.php
// England Sports Shop - Database + (optional) files backup
// IMPORTANT: update DB credentials below if needed

set_time_limit(0);
error_reporting(E_ALL);

// ---------- CONFIG ----------
$host     = 'localhost';
$username = 'root';
$password = '';
$database = 'england';            // <-- change if your DB name is different
$backupDir = 'D:/backup/'; // folder to store backups (must be writable)
$include_project_files = false;   // set true to also include project files in a ZIP
$project_zip_exclude = ['backups']; // folders to exclude when zipping project

// create backup dir if not exists
if (!is_dir($backupDir)) {
    if (!mkdir($backupDir, 0755, true)) {
        die("Failed to create backup folder: $backupDir");
    }
}

$timestamp = date('Y-m-d_H-i-s');
$backupBase = "backup_{$database}_{$timestamp}";
$sqlFile = $backupDir . $backupBase . '.sql';
$gzFile  = $sqlFile . '.gz';
$zipFile = $backupDir . $backupBase . '_files.zip';

// ---------- CONNECT ----------
$conn = new mysqli($host, $username, $password, $database);
if ($conn->connect_error) {
    die("DB connect error: " . $conn->connect_error);
}
$conn->set_charset('utf8mb4');

// ---------- CREATE SQL DUMP (streaming to file) ----------
$fp = fopen($sqlFile, 'w');
if (!$fp) {
    die("Cannot open file for writing: $sqlFile");
}

// header
fwrite($fp, "-- Backup for database `{$database}`\n");
fwrite($fp, "-- Generated: " . date('Y-m-d H:i:s') . "\n\n");
fwrite($fp, "SET FOREIGN_KEY_CHECKS=0;\n\n");

// get tables
$tablesRes = $conn->query("SHOW TABLES");
if (!$tablesRes) {
    fclose($fp);
    die("Error listing tables: " . $conn->error);
}

while ($tRow = $tablesRes->fetch_row()) {
    $table = $tRow[0];
    fwrite($fp, "-- ----------------------------\n");
    fwrite($fp, "-- Table structure for `$table`\n");
    fwrite($fp, "-- ----------------------------\n\n");

    // create table statement
    $createRes = $conn->query("SHOW CREATE TABLE `{$table}`");
    if ($createRes) {
        $cRow = $createRes->fetch_row();
        $createSQL = $cRow[1] ?? '';
        fwrite($fp, $createSQL . ";\n\n");
    }

    // dump table data
    $dataRes = $conn->query("SELECT * FROM `{$table}`");
    if ($dataRes && $dataRes->num_rows > 0) {
        fwrite($fp, "-- Dumping data for table `$table`\n");
        // prepare column names
        $columns = [];
        while ($finfo = $dataRes->fetch_field()) {
            $columns[] = "`" . $finfo->name . "`";
        }
        $colList = implode(', ', $columns);

        // go back to start of data rows
        $dataRes->data_seek(0);

        while ($row = $dataRes->fetch_assoc()) {
            $vals = [];
            foreach ($row as $val) {
                if (is_null($val)) {
                    $vals[] = "NULL";
                } else {
                    // escape binary/text safely
                    $vals[] = "'" . $conn->real_escape_string($val) . "'";
                }
            }
            $valList = implode(', ', $vals);
            $insert = "INSERT INTO `{$table}` ({$colList}) VALUES ({$valList});\n";
            fwrite($fp, $insert);
        }
        fwrite($fp, "\n");
    }
}

fwrite($fp, "SET FOREIGN_KEY_CHECKS=1;\n");
fclose($fp);

// ---------- Compress .sql -> .sql.gz ----------
$src = fopen($sqlFile, 'rb');
$gz = gzopen($gzFile, 'wb9');
if ($src === false || $gz === false) {
    // cleanup and error
    if ($src) fclose($src);
    if ($gz) gzclose($gz);
    unlink($sqlFile);
    die("Failed to create compressed backup file.");
}
while (!feof($src)) {
    $chunk = fread($src, 1024 * 512);
    gzwrite($gz, $chunk);
}
fclose($src);
gzclose($gz);

// optionally remove plaintext SQL to save space (uncomment if you want)
if (file_exists($gzFile)) {
    @unlink($sqlFile);
}

// ---------- (Optional) ZIP project files ----------
if ($include_project_files) {
    if (!extension_loaded('zip')) {
        // warn but continue
        error_log("Zip extension not available; skipping project files zip.");
    } else {
        $zip = new ZipArchive();
        if ($zip->open($zipFile, ZipArchive::CREATE) === true) {
            $rootPath = realpath(__DIR__);
            $files = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($rootPath),
                RecursiveIteratorIterator::LEAVES_ONLY
            );
            foreach ($files as $name => $file) {
                if (!$file->isFile()) continue;
                $filePath = $file->getRealPath();
                // skip backup folder itself and excluded patterns
                $relativePath = substr($filePath, strlen($rootPath) + 1);
                $skip = false;
                foreach ($project_zip_exclude as $ex) {
                    if (stripos($relativePath, trim($ex, '/\\')) === 0) { $skip = true; break; }
                }
                if ($skip) continue;
                // add file
                $zip->addFile($filePath, $relativePath);
            }
            $zip->close();
        } else {
            error_log("Failed to create project zip: $zipFile");
        }
    }
}

// ---------- OUTPUT / DOWNLOAD ----------
if (php_sapi_name() !== 'cli') {
    // If accessed from browser, force download of the .gz backup
    if (file_exists($gzFile)) {
        header('Content-Description: File Transfer');
        header('Content-Type: application/gzip');
        header('Content-Disposition: attachment; filename="' . basename($gzFile) . '"');
        header('Content-Length: ' . filesize($gzFile));
        flush();
        readfile($gzFile);
        exit;
    } else {
        echo "Backup created but compressed file not found.";
    }
} else {
    // CLI message
    echo "Backup completed: " . ($include_project_files && file_exists($zipFile) ? "$gzFile , $zipFile" : $gzFile) . PHP_EOL;
}
