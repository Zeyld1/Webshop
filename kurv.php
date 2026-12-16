<?php
session_start();

require_once 'database.php';

// Sørger for, at $_SESSION['kurv'] altid findes som et array
if (!isset($_SESSION['kurv']) || !is_array($_SESSION['kurv'])) {
    $_SESSION['kurv'] = [];
}

// Håndtérer brugerens handlinger via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $handling = $_POST['handling'] ?? '';

    // Lægger vare i kurven (eller læg ekstra stk. til)
    if ($handling === 'laeg_i_kurv') {
        $produktId = (int) ($_POST['produkt_id'] ?? 0);
        $antal     = (int) ($_POST['antal'] ?? 1);

        if ($produktId > 0 && $antal > 0) {
            // Henter varens lagerantal fra databasen med prepared statement
            $stmt = $pdo->prepare("SELECT lagerantal FROM gs_produkter WHERE produkt_id = :id");
            $stmt->execute([':id' => $produktId]);
            $vare = $stmt->fetch();

            if ($vare) {
                $maxLager   = (int) $vare['lagerantal'];
                $nuvaerende = (int) ($_SESSION['kurv'][$produktId] ?? 0);
                $nytAntal   = min($nuvaerende + $antal, $maxLager);

                if ($nytAntal > 0) {
                    $_SESSION['kurv'][$produktId] = $nytAntal;
                }
            }
        }
    }

    // Opdaterer antal for en vare i kurven
    if ($handling === 'opdater_antal') {
        $produktId = (int) ($_POST['produkt_id'] ?? 0);
        $nytAntal  = (int) ($_POST['antal'] ?? 0);

        if ($produktId > 0) {
            if ($nytAntal <= 0) {
                unset($_SESSION['kurv'][$produktId]);
            } else {
                $stmt = $pdo->prepare("SELECT lagerantal FROM gs_produkter WHERE produkt_id = :id");
                $stmt->execute([':id' => $produktId]);
                $vare = $stmt->fetch();

                if ($vare) {
                    $maxLager = (int) $vare['lagerantal'];
                    if ($maxLager <= 0) {
                        unset($_SESSION['kurv'][$produktId]);
                    } else {
                        $_SESSION['kurv'][$produktId] = min($nytAntal, $maxLager);
                    }
                }
            }
        }
    }

    // Fjerner vare helt fra kurven
    if ($handling === 'fjern_vare') {
        $produktId = (int) ($_POST['produkt_id'] ?? 0);
        if ($produktId > 0) {
            unset($_SESSION['kurv'][$produktId]);
        }
    }

    // Post/Redirect/Get: Undgår at F5/opdater sender formularen igen
    header('Location: kurv.php');
    exit;
}
```[cite: 2]