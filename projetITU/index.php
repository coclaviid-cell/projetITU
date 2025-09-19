<?php
// index.php

$data_file = __DIR__ . '/data/inscrits.json';

// Création du fichier si nécessaire
if (!file_exists($data_file)) {
    if (!is_dir(dirname($data_file))) mkdir(dirname($data_file), 0755, true);
    file_put_contents($data_file, json_encode([], JSON_PRETTY_PRINT), LOCK_EX);
}

// -------- FONCTIONS --------
function load_numbers() {
    global $data_file;
    $json = @file_get_contents($data_file);
    $arr = json_decode($json, true);
    if (!is_array($arr)) $arr = [];
    return array_map('intval', $arr);
}

function save_numbers(array $arr) {
    global $data_file;
    $arr = array_values(array_unique(array_map('intval', $arr)));
    sort($arr, SORT_NUMERIC);
    file_put_contents($data_file, json_encode($arr, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);
}

// -------- LOGIQUE --------
$numbers = load_numbers();

$flash = '';
$flash_class = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $num = intval($_POST['numero'] ?? 0);
        if ($num < 1 || $num > 10000) {
            $flash = "Le numéro doit être compris entre 1 et 10 000.";
            $flash_class = "warning";
        } elseif (in_array($num, $numbers, true)) {
            $flash = "Le numéro <strong>$num</strong> est déjà ajouté !";
            $flash_class = "danger";
        } else {
            $numbers[] = $num;
            save_numbers($numbers);
            $flash = "✅ Le numéro <strong>$num</strong> a été ajouté.";
            $flash_class = "success";
        }
    } elseif ($action === 'delete') {
        $num = intval($_POST['numero'] ?? 0);
        if (in_array($num, $numbers, true)) {
            $numbers = array_filter($numbers, fn($v) => intval($v) !== $num);
            save_numbers($numbers);
            $flash = "🗑️ Le numéro <strong>$num</strong> a été supprimé.";
            $flash_class = "success";
        } else {
            $flash = "Le numéro <strong>$num</strong> n'existe pas.";
            $flash_class = "danger";
        }
    }
}

// Recherche (GET)
$search_q = null;
$search_result = null;
if (isset($_GET['q']) && $_GET['q'] !== '') {
    $search_q = intval($_GET['q']);
    if ($search_q >= 1 && $search_q <= 10000) {
        $search_result = in_array($search_q, $numbers, true);
    } else {
        $search_result = null;
    }
}
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Gestion Numéros</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    :root{
      --bg: #0d1b2a;
      --card: #0f2940;
      --header: #11283a;
      --primary: #1b74e4;
      --primary-dark: #155ab6;
    }
    body { background: var(--bg); color: #eef6ff; font-family: "Segoe UI", Roboto, sans-serif; padding: 20px; }
    .card { background: linear-gradient(180deg, rgba(255,255,255,0.02), rgba(255,255,255,0.01)); border: none; border-radius: 14px; box-shadow: 0 10px 30px rgba(2,6,23,0.6); }
    .card-header { background: var(--header); color: #fff; font-weight:600; border-top-left-radius: 14px; border-top-right-radius:14px; }
    .btn-primary { background: var(--primary); border: none; border-radius: 10px; }
    .btn-primary:hover { background: var(--primary-dark); }
    .form-control { border-radius: 10px; background: rgba(255,255,255,0.03); color: #e8f1ff; border: 1px solid rgba(255,255,255,0.04); }
    .badge-num { background: rgba(27,116,228,0.12); color: var(--primary); border-radius: 10px; padding: 8px 12px; font-weight:600; }
    .small-btn { padding: 4px 8px; font-size: 0.85rem; border-radius:8px; }
    .list-wrap { max-height: 300px; overflow:auto; padding:10px; }
    @media (max-width:576px){ .container { padding: 0 8px; } }
  </style>
</head>
<body>
<div class="container" style="max-width:900px;">
  <div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
      <div>🔍 Rechercher un numéro</div>
      <div style="font-size:0.9rem; color:#bcd9ff">Plage : 1 — 10 000</div>
    </div>
    <div class="card-body">
      <?php if ($flash): ?>
        <div class="alert alert-<?= htmlspecialchars($flash_class) ?> alert-dismissible fade show" role="alert">
          <?= $flash ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
        </div>
      <?php endif; ?>

      <form class="row g-2" method="get" action="">
        <div class="col-9 col-sm-10">
          <input type="number" name="q" class="form-control" placeholder="Ex : 4021" value="<?= $search_q !== null ? htmlspecialchars($search_q) : '' ?>" min="1" max="10000">
        </div>
        <div class="col-3 col-sm-2 d-grid">
          <button class="btn btn-primary" type="submit">Rechercher</button>
        </div>
      </form>

      <div class="mt-3">
        <?php if ($search_q !== null): ?>
            <?php if ($search_result === true): ?>
              <div class="badge bg-success">✅ Le numéro <strong><?= htmlspecialchars($search_q) ?></strong> est inscrit.</div>
            <?php elseif ($search_result === false): ?>
              <div class="badge bg-warning text-dark">❌ Le numéro <strong><?= htmlspecialchars($search_q) ?></strong> n'est pas inscrit.</div>
            <?php else: ?>
              <div class="badge bg-danger">⚠️ Numéro hors plage (1-10 000)</div>
            <?php endif; ?>
        <?php else: ?>
            <div class="text-muted" style="font-size:0.95rem;">Tape un numéro et clique sur « Rechercher ».</div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="row g-3">
    <!-- Ajouter -->
    <div class="col-12 col-lg-5">
      <div class="card">
        <div class="card-header">➕ Ajouter un numéro</div>
        <div class="card-body">
          <form method="post" class="row g-2">
            <input type="hidden" name="action" value="add">
            <div class="col-12">
              <label class="form-label">Numéro (1 — 10 000)</label>
              <input type="number" name="numero" class="form-control" placeholder="Ex : 4020" min="1" max="10000" required>
            </div>
            <div class="col-12 d-grid mt-2">
              <button class="btn btn-primary" type="submit">Ajouter</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Liste et suppression -->
    <div class="col-12 col-lg-7">
      <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
          <div>📋 Numéros inscrits <span class="text-muted" style="font-weight:600">(<?= count($numbers) ?>)</span></div>
          <div style="font-size:0.9rem;"><small>Cliquer sur la corbeille pour supprimer</small></div>
        </div>
        <div class="card-body">
          <?php if (empty($numbers)): ?>
            <div class="text-muted">Aucun numéro pour l'instant.</div>
          <?php else: ?>
            <div class="list-wrap d-flex flex-wrap gap-2 align-items-start">
              <?php foreach ($numbers as $num): ?>
                <div class="d-flex align-items-center gap-2 bg-white bg-opacity-3 p-2 rounded" style="min-width:110px;">
                  <div class="badge-num"><?= htmlspecialchars($num) ?></div>
                  <form method="post" onsubmit="return confirm('Supprimer <?= htmlspecialchars($num) ?> ?');" style="margin:0;">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="numero" value="<?= htmlspecialchars($num) ?>">
                    <button type="submit" class="btn btn-sm btn-outline-light small-btn" title="Supprimer">🗑️</button>
                  </form>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="mt-3 text-center text-muted" style="font-size:0.85rem;">
    <div>Fichier de stockage : <code>data/inscrits.json</code> — format JSON, trié et unique.</div>
  </div>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
