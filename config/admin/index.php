<?php
/**
 * ═══════════════════════════════════════════════════════
 *  UATM GASA FORMATION — admin/index.php
 *  Tableau de bord administration des demandes
 * ═══════════════════════════════════════════════════════
 */
require_once __DIR__ . '/../config/db.php';
session_start();

/* ── Auth simple ── */
$logged_in = isset($_SESSION['admin_id']);

/* Login */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    $e = trim($_POST['email']    ?? '');
    $p = trim($_POST['password'] ?? '');
    try {
        $db   = getDB();
        $stmt = $db->prepare("SELECT * FROM admins WHERE email = ? AND actif = 1 LIMIT 1");
        $stmt->execute([$e]);
        $admin = $stmt->fetch();
        if ($admin && password_verify($p, $admin['password_hash'])) {
            $_SESSION['admin_id']  = $admin['id'];
            $_SESSION['admin_nom'] = $admin['prenom'] . ' ' . $admin['nom'];
            $db->prepare("UPDATE admins SET dernier_login = NOW() WHERE id = ?")->execute([$admin['id']]);
            header('Location: index.php'); exit;
        }
        $login_error = 'Email ou mot de passe incorrect.';
    } catch (PDOException $ex) {
        $login_error = 'Erreur BD : ' . $ex->getMessage();
    }
}

/* Logout */
if (isset($_GET['logout'])) { session_destroy(); header('Location: index.php'); exit; }

/* Changer statut */
if ($logged_in && isset($_POST['action']) && $_POST['action'] === 'statut') {
    try {
        getDB()->prepare("UPDATE demandes_inscription SET statut = ?, updated_at = NOW() WHERE id = ?")
               ->execute([$_POST['statut'], (int)$_POST['id']]);
    } catch (PDOException $ex) { }
    header('Location: index.php?page=' . ($_GET['page'] ?? 1)); exit;
}

/* Supprimer */
if ($logged_in && isset($_GET['delete'])) {
    try { getDB()->prepare("DELETE FROM demandes_inscription WHERE id = ?")->execute([(int)$_GET['delete']]); }
    catch (PDOException $ex) { }
    header('Location: index.php'); exit;
}

/* ── Données dashboard ── */
$stats = ['total'=>0,'nouvelles'=>0,'aujourd_hui'=>0,'nb_filieres'=>0];
$demandes = [];
$search   = clean($_GET['q']       ?? '');
$filtre   = clean($_GET['statut']  ?? '');
$page     = max(1, (int)($_GET['page'] ?? 1));
$per_page = 15;

if ($logged_in) {
    try {
        $db    = getDB();
        $stats = $db->query("SELECT * FROM v_dashboard LIMIT 1")->fetch();

        /* Requête demandes avec filtres */
        $where  = [];
        $params = [];
        if ($search) {
            $where[]  = "(nom LIKE :q OR prenom LIKE :q OR email LIKE :q OR filiere LIKE :q)";
            $params[':q'] = '%' . $search . '%';
        }
        if ($filtre) {
            $where[]  = "statut = :s";
            $params[':s'] = $filtre;
        }
        $clause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        /* Total pour pagination */
        $count_stmt = $db->prepare("SELECT COUNT(*) FROM demandes_inscription $clause");
        $count_stmt->execute($params);
        $total_rows  = (int)$count_stmt->fetchColumn();
        $total_pages = ceil($total_rows / $per_page);
        $offset      = ($page - 1) * $per_page;

        $sql = "SELECT * FROM demandes_inscription $clause ORDER BY created_at DESC LIMIT $per_page OFFSET $offset";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $demandes = $stmt->fetchAll();

    } catch (PDOException $ex) {
        $db_error = $ex->getMessage();
    }
}

function clean($v) { return htmlspecialchars(strip_tags(trim((string)$v)), ENT_QUOTES, 'UTF-8'); }
function badge_statut($s) {
    $map = [
        'nouveau'  => ['#C9A853','#000','Nouveau'],
        'en_cours' => ['#3b82f6','#fff','En cours'],
        'traite'   => ['#22c55e','#fff','Traité'],
        'rejete'   => ['#ef4444','#fff','Rejeté'],
    ];
    [$bg,$col,$label] = $map[$s] ?? ['#666','#fff',$s];
    return "<span style='background:$bg;color:$col;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:700;'>$label</span>";
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title>Admin — UATM GASA Formation</title>
<link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@400;600;700;800&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Nunito Sans',sans-serif;background:#050C18;color:#E2EAF8;min-height:100vh}
a{text-decoration:none;color:inherit}

/* Layout */
.layout{display:grid;grid-template-columns:260px 1fr;min-height:100vh}
.sidebar{background:#0A1628;border-right:1px solid rgba(201,168,83,.15);padding:0;position:sticky;top:0;height:100vh;overflow-y:auto;display:flex;flex-direction:column}
.main{overflow-x:auto;padding:32px}

/* Sidebar */
.sb-logo{padding:24px 20px;border-bottom:1px solid rgba(201,168,83,.15);display:flex;align-items:center;gap:12px}
.sb-badge{width:40px;height:40px;background:linear-gradient(135deg,#C9A853,#A07830);border-radius:8px;display:flex;align-items:center;justify-content:center;color:#000;font-weight:900;font-size:.85rem}
.sb-brand{font-size:.9rem;font-weight:800;color:#C9A853}
.sb-sub  {font-size:.7rem;color:#8AA0C0}
.sb-nav  {flex:1;padding:16px 0}
.sb-link {display:flex;align-items:center;gap:12px;padding:12px 20px;color:#8AA0C0;font-size:.9rem;font-weight:600;transition:.2s;cursor:pointer}
.sb-link:hover,.sb-link.active{background:rgba(201,168,83,.1);color:#C9A853;border-right:3px solid #C9A853}
.sb-link i{width:18px;text-align:center;font-size:.95rem}
.sb-section{padding:12px 20px 6px;font-size:.68rem;font-weight:800;letter-spacing:.15em;text-transform:uppercase;color:rgba(255,255,255,.25)}
.sb-bottom{padding:16px 20px;border-top:1px solid rgba(201,168,83,.15)}
.sb-user{font-size:.82rem;color:#8AA0C0;margin-bottom:10px}
.sb-user strong{color:#E2EAF8;display:block}
.btn-logout{display:flex;align-items:center;gap:8px;padding:8px 14px;background:rgba(239,68,68,.15);color:#ff6b6b;border:1px solid rgba(239,68,68,.3);border-radius:8px;font-size:.82rem;font-weight:700;cursor:pointer;transition:.2s;width:100%;justify-content:center}
.btn-logout:hover{background:rgba(239,68,68,.25)}

/* Cards stats */
.stats-row{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:28px}
.stat-card{background:#0D1A30;border:1px solid rgba(201,168,83,.15);border-radius:12px;padding:22px;display:flex;align-items:center;gap:16px;transition:.2s}
.stat-card:hover{border-color:rgba(201,168,83,.35);transform:translateY(-2px)}
.stat-icon{width:48px;height:48px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:1.2rem;flex-shrink:0}
.si-gold  {background:rgba(201,168,83,.15);color:#C9A853}
.si-blue  {background:rgba(59,130,246,.15);color:#60a5fa}
.si-green {background:rgba(34,197,94,.15);color:#4ade80}
.si-purple{background:rgba(168,85,247,.15);color:#c084fc}
.stat-num {font-size:1.9rem;font-weight:800;color:#E2EAF8;line-height:1}
.stat-lbl {font-size:.78rem;color:#8AA0C0;margin-top:3px}

/* Table */
.table-card{background:#0D1A30;border:1px solid rgba(201,168,83,.15);border-radius:14px;overflow:hidden}
.table-header{padding:20px 24px;display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid rgba(255,255,255,.05);flex-wrap:wrap;gap:12px}
.table-title{font-size:1.1rem;font-weight:800}
.table-tools{display:flex;gap:10px;flex-wrap:wrap}
.search-box{display:flex;align-items:center;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.1);border-radius:8px;padding:8px 14px;gap:8px}
.search-box input{background:none;border:none;outline:none;color:#E2EAF8;font-family:inherit;font-size:.88rem;width:200px}
.search-box i{color:#8AA0C0;font-size:.85rem}
.filter-select{background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.1);border-radius:8px;padding:8px 14px;color:#E2EAF8;font-family:inherit;font-size:.88rem;outline:none;cursor:pointer}
.filter-select option{background:#0D1A30}

table{width:100%;border-collapse:collapse}
thead th{padding:12px 16px;text-align:left;font-size:.72rem;font-weight:800;text-transform:uppercase;letter-spacing:.1em;color:#8AA0C0;border-bottom:1px solid rgba(255,255,255,.06);white-space:nowrap}
tbody tr{transition:.15s}
tbody tr:hover{background:rgba(201,168,83,.04)}
tbody td{padding:13px 16px;font-size:.88rem;color:#E2EAF8;border-bottom:1px solid rgba(255,255,255,.04);vertical-align:middle}
.td-muted{color:#8AA0C0;font-size:.82rem}

.actions{display:flex;gap:6px;flex-wrap:wrap}
.act-btn{padding:5px 10px;border-radius:6px;font-size:.75rem;font-weight:700;cursor:pointer;border:none;transition:.2s}
.act-en-cours{background:rgba(59,130,246,.2);color:#60a5fa}  .act-en-cours:hover{background:rgba(59,130,246,.35)}
.act-traite  {background:rgba(34,197,94,.2);color:#4ade80}   .act-traite:hover{background:rgba(34,197,94,.35)}
.act-rejete  {background:rgba(239,68,68,.2);color:#f87171}   .act-rejete:hover{background:rgba(239,68,68,.35)}
.act-delete  {background:rgba(239,68,68,.12);color:#f87171;border:1px solid rgba(239,68,68,.25)}  .act-delete:hover{background:rgba(239,68,68,.28)}

/* Pagination */
.pager{padding:16px 24px;display:flex;justify-content:space-between;align-items:center;border-top:1px solid rgba(255,255,255,.05)}
.pager-info{font-size:.82rem;color:#8AA0C0}
.pager-btns{display:flex;gap:6px}
.pg-btn{padding:7px 14px;border-radius:8px;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.08);color:#8AA0C0;font-size:.82rem;font-weight:700;cursor:pointer;transition:.2s;text-decoration:none}
.pg-btn:hover,.pg-btn.active{background:rgba(201,168,83,.15);border-color:rgba(201,168,83,.35);color:#C9A853}

/* Page title */
.page-title{font-size:1.6rem;font-weight:800;margin-bottom:6px}
.page-breadcrumb{font-size:.83rem;color:#8AA0C0;margin-bottom:28px}
.page-breadcrumb a{color:#C9A853}

/* Login page */
.login-wrap{display:flex;align-items:center;justify-content:center;min-height:100vh;background:#050C18;padding:24px}
.login-box{background:#0D1A30;border:1px solid rgba(201,168,83,.2);border-radius:16px;padding:44px;width:100%;max-width:420px}
.login-logo{text-align:center;margin-bottom:32px}
.login-logo .badge{width:56px;height:56px;background:linear-gradient(135deg,#C9A853,#A07830);border-radius:12px;display:inline-flex;align-items:center;justify-content:center;color:#000;font-weight:900;font-size:1.1rem;margin-bottom:12px}
.login-logo h2{font-size:1.4rem;color:#C9A853}
.login-logo p{font-size:.82rem;color:#8AA0C0;margin-top:4px}
.form-group{margin-bottom:18px}
.form-group label{display:block;font-size:.78rem;font-weight:700;color:#8AA0C0;letter-spacing:.07em;text-transform:uppercase;margin-bottom:7px}
.form-group input{width:100%;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.1);border-radius:8px;padding:12px 16px;color:#E2EAF8;font-family:inherit;font-size:.9rem;outline:none;transition:.2s}
.form-group input:focus{border-color:#C9A853;background:rgba(201,168,83,.05)}
.btn-login{width:100%;padding:14px;background:linear-gradient(135deg,#C9A853,#A07830);color:#000;font-weight:800;font-size:.95rem;border:none;border-radius:50px;cursor:pointer;transition:.2s;margin-top:6px}
.btn-login:hover{transform:translateY(-1px);box-shadow:0 4px 18px rgba(201,168,83,.4)}
.alert-err{background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.3);color:#ff6b6b;padding:12px 16px;border-radius:8px;font-size:.88rem;margin-bottom:18px}
.empty-row td{text-align:center;padding:40px!important;color:#8AA0C0}
</style>
</head>
<body>

<?php if (!$logged_in): /* ═══ PAGE LOGIN ═══ */ ?>
<div class="login-wrap">
  <div class="login-box">
    <div class="login-logo">
      <div class="badge">UATM</div>
      <h2>Administration</h2>
      <p>UATM GASA Formation — Tableau de bord</p>
    </div>
    <?php if (!empty($login_error)): ?>
      <div class="alert-err"><i class="fas fa-exclamation-circle"></i> <?= $login_error ?></div>
    <?php endif; ?>
    <form method="POST">
      <input type="hidden" name="action" value="login"/>
      <div class="form-group">
        <label>Email</label>
        <input type="email" name="email" placeholder="admin@uatm-gasa.com" required autofocus/>
      </div>
      <div class="form-group">
        <label>Mot de passe</label>
        <input type="password" name="password" placeholder="••••••••" required/>
      </div>
      <button type="submit" class="btn-login"><i class="fas fa-sign-in-alt"></i> Se connecter</button>
    </form>
    <p style="text-align:center;margin-top:20px;font-size:.78rem;color:#8AA0C0">
      <a href="../index.html" style="color:#C9A853"><i class="fas fa-arrow-left"></i> Retour au site</a>
    </p>
  </div>
</div>

<?php else: /* ═══ DASHBOARD ═══ */ ?>
<div class="layout">

  <!-- SIDEBAR -->
  <aside class="sidebar">
    <div class="sb-logo">
      <div class="sb-badge">UATM</div>
      <div>
        <div class="sb-brand">GASA Formation</div>
        <div class="sb-sub">Administration</div>
      </div>
    </div>
    <nav class="sb-nav">
      <div class="sb-section">Navigation</div>
      <a href="index.php" class="sb-link active"><i class="fas fa-chart-bar"></i> Tableau de bord</a>
      <a href="index.php?vue=demandes" class="sb-link"><i class="fas fa-file-alt"></i> Demandes d'inscription</a>

      <div class="sb-section" style="margin-top:10px">Contenu</div>
      <a href="index.php?vue=actualites" class="sb-link"><i class="fas fa-newspaper"></i> Actualités</a>
      <a href="index.php?vue=filieres"   class="sb-link"><i class="fas fa-graduation-cap"></i> Filières</a>

      <div class="sb-section" style="margin-top:10px">Outils</div>
      <a href="../index.html" target="_blank" class="sb-link"><i class="fas fa-globe"></i> Voir le site</a>
      <a href="?export=csv" class="sb-link"><i class="fas fa-download"></i> Exporter CSV</a>
    </nav>
    <div class="sb-bottom">
      <div class="sb-user">Connecté en tant que<strong><?= clean($_SESSION['admin_nom'] ?? '') ?></strong></div>
      <a href="?logout=1" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
    </div>
  </aside>

  <!-- MAIN -->
  <main class="main">
    <div class="page-title">Tableau de bord</div>
    <div class="page-breadcrumb">
      <a href="../index.html">UATM GASA Formation</a> › Administration
    </div>

    <!-- Stats -->
    <div class="stats-row">
      <div class="stat-card">
        <div class="stat-icon si-gold"><i class="fas fa-file-alt"></i></div>
        <div>
          <div class="stat-num"><?= number_format($stats['total_demandes'] ?? 0) ?></div>
          <div class="stat-lbl">Total demandes</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon si-blue"><i class="fas fa-bell"></i></div>
        <div>
          <div class="stat-num"><?= $stats['demandes_nouvelles'] ?? 0 ?></div>
          <div class="stat-lbl">Nouvelles</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon si-green"><i class="fas fa-calendar-day"></i></div>
        <div>
          <div class="stat-num"><?= $stats['demandes_aujourd_hui'] ?? 0 ?></div>
          <div class="stat-lbl">Aujourd'hui</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon si-purple"><i class="fas fa-layer-group"></i></div>
        <div>
          <div class="stat-num"><?= $stats['nb_filieres'] ?? 0 ?></div>
          <div class="stat-lbl">Filières actives</div>
        </div>
      </div>
    </div>

    <!-- Table demandes -->
    <div class="table-card">
      <div class="table-header">
        <span class="table-title"><i class="fas fa-file-alt" style="color:#C9A853;margin-right:8px"></i>
          Demandes d'inscription
          <?php if ($total_rows ?? 0): ?>
            <span style="font-size:.8rem;color:#8AA0C0;font-weight:600">(<?= $total_rows ?> résultat<?= $total_rows > 1 ? 's' : '' ?>)</span>
          <?php endif; ?>
        </span>
        <div class="table-tools">
          <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap">
            <div class="search-box">
              <i class="fas fa-search"></i>
              <input type="text" name="q" placeholder="Rechercher…" value="<?= clean($_GET['q'] ?? '') ?>"/>
            </div>
            <select name="statut" class="filter-select" onchange="this.form.submit()">
              <option value="">Tous les statuts</option>
              <option value="nouveau"  <?= ($filtre === 'nouveau'  ? 'selected' : '') ?>>Nouveau</option>
              <option value="en_cours" <?= ($filtre === 'en_cours' ? 'selected' : '') ?>>En cours</option>
              <option value="traite"   <?= ($filtre === 'traite'   ? 'selected' : '') ?>>Traité</option>
              <option value="rejete"   <?= ($filtre === 'rejete'   ? 'selected' : '') ?>>Rejeté</option>
            </select>
            <button type="submit" style="background:rgba(201,168,83,.2);border:1px solid rgba(201,168,83,.3);color:#C9A853;border-radius:8px;padding:8px 14px;cursor:pointer;font-weight:700;font-size:.82rem"><i class="fas fa-filter"></i> Filtrer</button>
          </form>
        </div>
      </div>

      <div style="overflow-x:auto">
        <table>
          <thead>
            <tr>
              <th>#</th><th>Candidat</th><th>Email</th><th>Téléphone</th>
              <th>Filière</th><th>Niveau</th><th>Statut</th><th>Date</th><th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($demandes)): ?>
            <tr class="empty-row"><td colspan="9"><i class="fas fa-inbox" style="font-size:2rem;color:#8AA0C0;display:block;margin-bottom:10px"></i>Aucune demande trouvée</td></tr>
            <?php else: foreach ($demandes as $d): ?>
            <tr>
              <td style="font-weight:700;color:#C9A853"><?= str_pad($d['id'], 5, '0', STR_PAD_LEFT) ?></td>
              <td>
                <strong><?= clean($d['prenom'] . ' ' . $d['nom']) ?></strong>
              </td>
              <td><a href="mailto:<?= clean($d['email']) ?>" style="color:#8AA0C0"><?= clean($d['email']) ?></a></td>
              <td class="td-muted"><?= clean($d['telephone']) ?></td>
              <td>
                <?php if ($d['filiere']): ?>
                  <span style="font-size:.78rem"><?= clean($d['filiere']) ?></span>
                <?php else: ?>
                  <span class="td-muted">—</span>
                <?php endif; ?>
              </td>
              <td class="td-muted"><?= clean($d['niveau'] ?: '—') ?></td>
              <td><?= badge_statut($d['statut']) ?></td>
              <td class="td-muted"><?= date('d/m/Y H:i', strtotime($d['created_at'])) ?></td>
              <td>
                <div class="actions">
                  <?php if ($d['statut'] !== 'en_cours'): ?>
                  <form method="POST" style="display:inline">
                    <input type="hidden" name="action" value="statut"/>
                    <input type="hidden" name="id"     value="<?= $d['id'] ?>"/>
                    <input type="hidden" name="statut" value="en_cours"/>
                    <button type="submit" class="act-btn act-en-cours" title="Marquer en cours"><i class="fas fa-clock"></i></button>
                  </form>
                  <?php endif; ?>
                  <?php if ($d['statut'] !== 'traite'): ?>
                  <form method="POST" style="display:inline">
                    <input type="hidden" name="action" value="statut"/>
                    <input type="hidden" name="id"     value="<?= $d['id'] ?>"/>
                    <input type="hidden" name="statut" value="traite"/>
                    <button type="submit" class="act-btn act-traite" title="Marquer traité"><i class="fas fa-check"></i></button>
                  </form>
                  <?php endif; ?>
                  <?php if ($d['statut'] !== 'rejete'): ?>
                  <form method="POST" style="display:inline">
                    <input type="hidden" name="action" value="statut"/>
                    <input type="hidden" name="id"     value="<?= $d['id'] ?>"/>
                    <input type="hidden" name="statut" value="rejete"/>
                    <button type="submit" class="act-btn act-rejete" title="Rejeter"><i class="fas fa-times"></i></button>
                  </form>
                  <?php endif; ?>
                  <a href="?delete=<?= $d['id'] ?>" class="act-btn act-delete"
                     onclick="return confirm('Supprimer définitivement cette demande ?')"
                     title="Supprimer"><i class="fas fa-trash"></i></a>
                </div>
              </td>
            </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <?php if (($total_pages ?? 1) > 1): ?>
      <div class="pager">
        <span class="pager-info">Page <?= $page ?> / <?= $total_pages ?> — <?= $total_rows ?> demandes</span>
        <div class="pager-btns">
          <?php if ($page > 1): ?><a href="?page=<?= $page-1 ?>&q=<?= urlencode($search) ?>&statut=<?= $filtre ?>" class="pg-btn"><i class="fas fa-chevron-left"></i></a><?php endif; ?>
          <?php for ($i = max(1,$page-2); $i <= min($total_pages,$page+2); $i++): ?>
            <a href="?page=<?= $i ?>&q=<?= urlencode($search) ?>&statut=<?= $filtre ?>" class="pg-btn <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
          <?php endfor; ?>
          <?php if ($page < $total_pages): ?><a href="?page=<?= $page+1 ?>&q=<?= urlencode($search) ?>&statut=<?= $filtre ?>" class="pg-btn"><i class="fas fa-chevron-right"></i></a><?php endif; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>

  </main>
</div>

<?php
/* Export CSV */
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    try {
        $rows = getDB()->query("SELECT id,nom,prenom,email,telephone,filiere,niveau,statut,message,ip_address,created_at FROM demandes_inscription ORDER BY created_at DESC")->fetchAll();
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="uatm_inscriptions_' . date('Ymd') . '.csv"');
        $out = fopen('php://output','w');
        fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM UTF-8
        fputcsv($out, ['ID','Nom','Prénom','Email','Téléphone','Filière','Niveau','Statut','Message','IP','Date']);
        foreach ($rows as $r) { fputcsv($out, array_values($r)); }
        fclose($out);
        exit;
    } catch (PDOException $e) {}
}
?>
<?php endif; ?>
</body>
</html>