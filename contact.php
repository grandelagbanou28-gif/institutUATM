<?php
    
require_once __DIR__ . '/config/db.php';

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');

/* ── 1. Méthode ── */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

/* ── 2. Rate Limiting (MySQL) ── */
$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

try {
    $pdo = getDB();

    // Nettoyer les entrées expirées
    $pdo->exec("DELETE FROM rate_limit WHERE fenetre_fin < NOW()");

    // Vérifier la limite
    $stmt = $pdo->prepare("SELECT compteur, fenetre_fin FROM rate_limit WHERE ip_address = ?");
    $stmt->execute([$ip]);
    $rl = $stmt->fetch();

    if ($rl) {
        if ($rl['compteur'] >= MAX_REQUESTS) {
            http_response_code(429);
            echo json_encode(['success' => false, 'message' => 'Trop de tentatives. Veuillez patienter quelques minutes.']);
            exit;
        }
        $pdo->prepare("UPDATE rate_limit SET compteur = compteur + 1 WHERE ip_address = ?")
            ->execute([$ip]);
    } else {
        $pdo->prepare("INSERT INTO rate_limit (ip_address, compteur, fenetre_fin) VALUES (?, 1, DATE_ADD(NOW(), INTERVAL 10 MINUTE))")
            ->execute([$ip]);
    }

} catch (PDOException $e) {
    // Si la BD est indisponible, on continue sans rate limiting
    error_log('[UATM-RateLimit] ' . $e->getMessage());
}

/* ── 3. Helpers ── */
function clean(string $val): string {
    return htmlspecialchars(strip_tags(trim($val)), ENT_QUOTES, 'UTF-8');
}

function required_field(string $name): string {
    $val = clean($_POST[$name] ?? '');
    if ($val === '') {
        http_response_code(400);
        $label = ucfirst($name);
        echo json_encode(['success' => false, 'message' => "Le champ « $label » est requis."]);
        exit;
    }
    return $val;
}

/* ── 4. Collecte & Validation des champs ── */
$nom      = required_field('nom');
$prenom   = required_field('prenom');
$email_r  = clean($_POST['email']     ?? '');
$telephone= required_field('telephone');
$filiere  = clean($_POST['filiere']   ?? '');
$niveau   = clean($_POST['niveau']    ?? '');
$message  = clean($_POST['message']   ?? '');
$consent  = isset($_POST['consent']);

// Email
if (!filter_var($email_r, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Adresse email invalide.']);
    exit;
}
$email = $email_r;

// Consentement
if (!$consent) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Vous devez accepter la politique de confidentialité.']);
    exit;
}

// Longueur minimale
if (mb_strlen($nom) < 2 || mb_strlen($prenom) < 2) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Nom et prénom doivent comporter au moins 2 caractères.']);
    exit;
}

// Anti-spam honeypot
if (!empty($_POST['website'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Soumission invalide.']);
    exit;
}

$date_envoi = date('d/m/Y à H:i:s');

/* ── 5. Enregistrement en base de données ── */
$db_ok = false;
$new_id = null;

try {
    $pdo = getDB();

    $sql = "INSERT INTO demandes_inscription
              (nom, prenom, email, telephone, filiere, niveau, message, statut, ip_address)
            VALUES
              (:nom, :prenom, :email, :telephone, :filiere, :niveau, :message, 'nouveau', :ip)";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':nom'       => $nom,
        ':prenom'    => $prenom,
        ':email'     => $email,
        ':telephone' => $telephone,
        ':filiere'   => $filiere  ?: null,
        ':niveau'    => $niveau   ?: null,
        ':message'   => $message  ?: null,
        ':ip'        => $ip,
    ]);

    $new_id = $pdo->lastInsertId();
    $db_ok  = true;

} catch (PDOException $e) {
    error_log('[UATM-DB] ' . $e->getMessage());
    // On continue : l'email sera quand même envoyé
}

/* ── 6. Email HTML à l'administration ── */
$subject_admin = "[UATM] Nouvelle demande #" . ($new_id ?? 'ERR') . " – $prenom $nom";

ob_start(); ?>
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"/>
<style>
  body  { font-family: 'Segoe UI',Arial,sans-serif; background:#f4f7fb; margin:0; padding:0; }
  .wrap { max-width:640px; margin:30px auto; background:#fff; border-radius:12px; overflow:hidden; box-shadow:0 4px 20px rgba(0,0,0,.08); }
  .hd   { background:linear-gradient(135deg,#0A1628,#1a3050); padding:30px 36px; }
  .hd h1{ color:#C9A853; font-size:21px; margin:0 0 5px; }
  .hd p { color:rgba(255,255,255,.65); font-size:13px; margin:0; }
  .bd   { padding:30px 36px; }
  .row  { display:flex; padding:10px 0; border-bottom:1px solid #eef1f6; }
  .lbl  { color:#8a9abb; font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:.04em; width:140px; flex-shrink:0; padding-top:2px; }
  .val  { color:#1a2a4a; font-size:14px; }
  .badge{ display:inline-block; padding:3px 10px; background:#C9A853; color:#000; border-radius:20px; font-size:12px; font-weight:700; }
  .id-box { background:linear-gradient(135deg,#0A1628,#1a3050); color:#C9A853; text-align:center; padding:14px; border-radius:8px; font-size:22px; font-weight:700; letter-spacing:.08em; margin-bottom:22px; }
  .msg  { background:#f8fafc; border-radius:8px; padding:16px; color:#334; font-size:14px; line-height:1.7; margin-top:8px; }
  .btn  { display:inline-block; padding:12px 28px; background:linear-gradient(135deg,#C9A853,#A07830); color:#000; font-weight:700; font-size:13px; border-radius:50px; text-decoration:none; margin-top:18px; }
  .ft   { background:#f4f7fb; padding:16px 36px; text-align:center; font-size:12px; color:#8a9abb; }
</style>
</head>
<body>
<div class="wrap">
  <div class="hd">
    <h1>🎓 UATM GASA Formation</h1>
    <p>Nouvelle demande de pré-inscription — <?= $date_envoi ?></p>
  </div>
  <div class="bd">
    <?php if ($new_id): ?>
    <div class="id-box">Dossier N° <?= str_pad($new_id, 5, '0', STR_PAD_LEFT) ?></div>
    <?php endif; ?>

    <div class="row"><span class="lbl">Nom complet</span><span class="val"><?= $prenom . ' ' . $nom ?></span></div>
    <div class="row"><span class="lbl">Email</span><span class="val"><a href="mailto:<?= $email ?>"><?= $email ?></a></span></div>
    <div class="row"><span class="lbl">Téléphone</span><span class="val"><?= $telephone ?></span></div>
    <div class="row"><span class="lbl">Filière</span><span class="val"><span class="badge"><?= $filiere ?: 'Non précisée' ?></span></span></div>
    <div class="row"><span class="lbl">Niveau</span><span class="val"><?= $niveau ?: 'Non précisé' ?></span></div>
    <div class="row"><span class="lbl">Adresse IP</span><span class="val"><?= htmlspecialchars($ip) ?></span></div>
    <div class="row"><span class="lbl">DB sauvegardé</span><span class="val"><?= $db_ok ? '✅ Oui (#' . $new_id . ')' : '❌ Non (voir logs)' ?></span></div>

    <?php if (!empty($message)): ?>
    <div class="msg"><strong>Message du candidat :</strong><br><?= nl2br($message) ?></div>
    <?php endif; ?>

    <a href="<?= SITE_URL ?>/admin/" class="btn">🔐 Accéder au tableau de bord</a>
  </div>
  <div class="ft">Envoyé automatiquement par <strong><?= SITE_NAME ?></strong> — <?= SITE_URL ?></div>
</div>
</body></html>
<?php
$body_admin = ob_get_clean();

/* ── 7. Email de confirmation au candidat ── */
$subject_user = "✅ Demande reçue – UATM GASA Formation";
$num_dossier  = $new_id ? str_pad($new_id, 5, '0', STR_PAD_LEFT) : 'PENDING';

ob_start(); ?>
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"/>
<style>
  body  { font-family:'Segoe UI',Arial,sans-serif; background:#f4f7fb; margin:0; padding:0; }
  .wrap { max-width:600px; margin:30px auto; background:#fff; border-radius:12px; overflow:hidden; box-shadow:0 4px 20px rgba(0,0,0,.08); }
  .hd   { background:linear-gradient(135deg,#0A1628,#1a3050); padding:36px; text-align:center; }
  .hd img{ width:80px;height:80px;border-radius:50%;border:3px solid #C9A853;margin-bottom:14px; }
  .hd h1 { color:#C9A853; font-size:22px; margin:0 0 5px; }
  .hd p  { color:rgba(255,255,255,.65); font-size:13px; margin:0; }
  .bd    { padding:36px; }
  .bd h2 { color:#1a2a4a; font-size:17px; margin-bottom:10px; }
  .bd p  { color:#5a6a8a; font-size:14px; line-height:1.8; margin-bottom:12px; }
  .dossier{ text-align:center; background:linear-gradient(135deg,#0A1628,#1a3050); border-radius:10px; padding:18px; margin:22px 0; }
  .dossier .num { color:#C9A853; font-size:28px; font-weight:700; letter-spacing:.1em; display:block; }
  .dossier .sub { color:rgba(255,255,255,.6); font-size:12px; margin-top:4px; }
  .info  { background:#f8fafc; border:1px solid #e2eaf8; border-radius:8px; padding:18px 22px; margin:18px 0; }
  .info .row { display:flex; padding:7px 0; border-bottom:1px solid #edf1f8; }
  .info .row:last-child { border:none; }
  .info .lbl { color:#8a9abb; font-size:12px; font-weight:700; text-transform:uppercase; width:110px; flex-shrink:0; }
  .info .val { color:#1a2a4a; font-size:13px; }
  .btn  { display:inline-block; padding:14px 32px; background:linear-gradient(135deg,#C9A853,#A07830); color:#000; font-weight:700; font-size:14px; border-radius:50px; text-decoration:none; }
  .cta  { text-align:center; margin:24px 0 8px; }
  .ct   { background:#0A1628; color:rgba(255,255,255,.75); padding:20px 36px; font-size:13px; line-height:1.8; }
  .ct a { color:#C9A853; }
  .ft   { background:#f4f7fb; padding:14px; text-align:center; font-size:11px; color:#8a9abb; }
</style>
</head>
<body>
<div class="wrap">
  <div class="hd">
    <img src="https://legrandfrere.africa/wp-content/uploads/312337367_551289043663286_1644867857425829210_n.jpg" alt="UATM"/>
    <h1>UATM GASA Formation</h1>
    <p>Le Générateur d'Avenir · Depuis 1992</p>
  </div>
  <div class="bd">
    <h2>Bonjour <?= $prenom ?> <?= $nom ?>,</h2>
    <p>Nous avons bien reçu votre demande de pré-inscription et elle a été enregistrée dans notre système. 
       Notre équipe des admissions vous contactera dans les <strong>48 heures ouvrables</strong>.</p>

    <div class="dossier">
      <span class="num">N° <?= $num_dossier ?></span>
      <span class="sub">Numéro de votre dossier — conservez-le pour vos échanges</span>
    </div>

    <div class="info">
      <div class="row"><span class="lbl">Filière</span><span class="val"><?= $filiere ?: 'Non précisée' ?></span></div>
      <div class="row"><span class="lbl">Niveau</span><span class="val"><?= $niveau   ?: 'Non précisé' ?></span></div>
      <div class="row"><span class="lbl">Date</span><span class="val"><?= $date_envoi ?></span></div>
    </div>

    <p>Pour toute question urgente, contactez-nous directement par 
       <strong>WhatsApp au +229 65 78 77 21</strong>.</p>

    <div class="cta">
      <a href="<?= SITE_URL ?>" class="btn">🌐 Visiter le site UATM</a>
    </div>
  </div>
  <div class="ct">
    <strong>UATM GASA Formation</strong><br>
    📍 2ème rue à gauche après le CEG Gbégamey, Cotonou, Bénin<br>
    📞 (+229) 21 30 86 87 &nbsp;|&nbsp; 📱 <strong>+229 65 78 77 21</strong> (WhatsApp)<br>
    ✉ <a href="mailto:<?= ADMIN_EMAIL ?>"><?= ADMIN_EMAIL ?></a>
    &nbsp;|&nbsp; 🌐 <a href="<?= SITE_URL ?>"><?= SITE_URL ?></a>
  </div>
  <div class="ft">© 2025 <?= SITE_NAME ?> — Tous droits réservés</div>
</div>
</body></html>
<?php
$body_user = ob_get_clean();

/* ── 8. Envoi des emails ── */
$hdrs = implode("\r\n", [
    'MIME-Version: 1.0',
    'Content-Type: text/html; charset=UTF-8',
    'From: UATM GASA Formation <noreply@uatm-gasa.com>',
    'Reply-To: ' . $email,
    'X-Mailer: PHP/' . PHP_VERSION,
]);

$mail_admin = mail(ADMIN_EMAIL,   $subject_admin, $body_admin, $hdrs);
                   mail(ADMIN_EMAIL_2, $subject_admin, $body_admin, $hdrs); // copie
$mail_user  = mail($email,        $subject_user,  $body_user,  $hdrs);

/* ── 9. Réponse finale JSON ── */
if ($db_ok || $mail_admin) {
    http_response_code(200);
    echo json_encode([
        'success'  => true,
        'dossier'  => $num_dossier,
        'message'  => "Merci $prenom ! Votre dossier N°$num_dossier a été enregistré. "
                    . "Vous recevrez une réponse sous 48h. WhatsApp : +229 65 78 77 21 📱"
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => "Une erreur technique est survenue. Contactez-nous directement au +229 65 78 77 21 (WhatsApp)."
    ]);
}
?>