<?php
session_start();

// प्रोडक्शन में इसे बदलें या config/env से लोड करें
define('ADMIN_PASS', 'Ranzu@2026');

$dataDir  = __DIR__ . '/data';
$dataFile = $dataDir . '/posts.json';
if (!is_dir($dataDir)) {
    mkdir($dataDir, 0755, true);
}

$categories = [
    'results'          => 'Results',
    'admit_cards'      => 'Admit Cards',
    'latest_jobs'      => 'Latest Jobs',
    'answer_key'       => 'Answer Key',
    'documents'        => 'Documents',
    'admission'        => 'Admission',
    'iti_jobs'         => '10th/ITI Jobs',
    'outsourcing_jobs' => 'Outsourcing Jobs',
    'syllabus'         => 'Syllabus',
];

function load_posts(string $file, array $categories): array {
    if (!file_exists($file)) {
        $empty = [];
        foreach (array_keys($categories) as $k) {
            $empty[$k] = [];
        }
        return $empty;
    }
    $json = json_decode((string)file_get_contents($file), true);
    if (!is_array($json)) {
        $json = [];
    }
    foreach (array_keys($categories) as $k) {
        if (!isset($json[$k]) || !is_array($json[$k])) {
            $json[$k] = [];
        }
    }
    return $json;
}

function save_posts(string $file, array $data): bool {
    $encoded = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    return $encoded !== false && file_put_contents($file, $encoded, LOCK_EX) !== false;
}

function sanitize_url(string $url): string {
    $url = trim($url);
    if ($url === '' || $url === '#') {
        return '#';
    }
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return '#';
    }
    $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
    return in_array($scheme, ['http', 'https'], true) ? $url : '#';
}

// Logout
if (isset($_GET['logout'])) {
    $_SESSION = [];
    session_destroy();
    header('Location: admin.php');
    exit;
}

// Login
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_pass'])) {
    if (hash_equals(ADMIN_PASS, (string)$_POST['login_pass'])) {
        session_regenerate_id(true);
        $_SESSION['ranzu_admin'] = true;
        header('Location: admin.php');
        exit;
    }
    $error = 'गलत पासवर्ड!';
}

if (empty($_SESSION['ranzu_admin'])):
?>
<!DOCTYPE html>
<html lang="hi">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin Login — Digital Update Ranzu</title>
  <style>
    body { font-family: Arial, sans-serif; background: #f4f6f9; display:flex; align-items:center; justify-content:center; height:100vh; margin:0; }
    .box { background:#fff; padding:24px; border:1px solid #cbd5e1; border-radius:6px; width:320px; }
    input, button { width:100%; padding:10px; margin-top:10px; box-sizing:border-box; border-radius:4px; }
    input { border:1px solid #94a3b8; }
    button { background:#c80000; color:#fff; border:none; font-weight:bold; cursor:pointer; }
    .err { color:#b91c1c; font-size:13px; margin-top:6px; }
  </style>
</head>
<body>
  <form class="box" method="post">
    <h2 style="margin:0 0 8px;">Ranzu Admin Login</h2>
    <?php if ($error): ?><div class="err"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <input type="password" name="login_pass" placeholder="Admin Password" required />
    <button type="submit">Login</button>
  </form>
</body>
</html>
<?php
exit;
endif;

$posts = load_posts($dataFile, $categories);
$msg   = '';
$err   = '';

// Add new post
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_post'])) {
    $cat   = (string)($_POST['category'] ?? 'latest_jobs');
    $title = trim((string)($_POST['title'] ?? ''));
    if (isset($categories[$cat]) && $title !== '') {
        $newItem = [
            'id'         => uniqid('post_', true),
            'title'      => $title,
            'short_info' => trim((string)($_POST['short_info'] ?? '')),
            'dates'      => trim((string)($_POST['dates'] ?? '')),
            'fee'        => trim((string)($_POST['fee'] ?? '')),
            'age'        => trim((string)($_POST['age'] ?? '')),
            'apply_url'  => sanitize_url((string)($_POST['apply_url'] ?? '#')),
            'pdf_url'    => sanitize_url((string)($_POST['pdf_url'] ?? '#')),
        ];
        array_unshift($posts[$cat], $newItem);
        if (save_posts($dataFile, $posts)) {
            $msg = 'नया अपडेट जुड़ गया!';
        } else {
            $err = 'सेव करने में समस्या आई। data/ फ़ोल्डर की permission जांचें।';
        }
    }
}

// Update existing post
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_post'])) {
    $cat     = (string)($_POST['category'] ?? '');
    $origCat = (string)($_POST['orig_category'] ?? $cat);
    $id      = (string)($_POST['id'] ?? '');
    $title   = trim((string)($_POST['title'] ?? ''));

    if (isset($posts[$origCat], $categories[$cat]) && $id !== '' && $title !== '') {
        $existing = null;
        foreach ($posts[$origCat] as $idx => $p) {
            if (($p['id'] ?? '') === $id) {
                $existing = $p;
                unset($posts[$origCat][$idx]);
                $posts[$origCat] = array_values($posts[$origCat]);
                break;
            }
        }

        $updatedItem = [
            'id'         => $id,
            'title'      => $title,
            'short_info' => trim((string)($_POST['short_info'] ?? '')),
            'dates'      => trim((string)($_POST['dates'] ?? '')),
            'fee'        => trim((string)($_POST['fee'] ?? '')),
            'age'        => trim((string)($_POST['age'] ?? ($existing['age'] ?? ''))),
            'apply_url'  => sanitize_url((string)($_POST['apply_url'] ?? '#')),
            'pdf_url'    => sanitize_url((string)($_POST['pdf_url'] ?? '#')),
        ];

        array_unshift($posts[$cat], $updatedItem);
        if (save_posts($dataFile, $posts)) {
            $msg = 'अपडेट सफलतापूर्वक बदल गया!';
        } else {
            $err = 'अपडेट सेव करने में समस्या आई।';
        }
    }
}

// Delete post
if (isset($_GET['delete'], $_GET['cat'])) {
    $cat = (string)$_GET['cat'];
    $id  = (string)$_GET['delete'];
    if (isset($posts[$cat])) {
        $posts[$cat] = array_values(array_filter(
            $posts[$cat],
            static fn($p) => (string)($p['id'] ?? '') !== $id
        ));
        save_posts($dataFile, $posts);
    }
    header('Location: admin.php?deleted=1');
    exit;
}
if (isset($_GET['deleted'])) {
    $msg = 'अपडेट हटा दिया गया।';
}

// Load post for editing
$editPost = null;
$editCat  = (string)($_GET['cat'] ?? '');
$editId   = (string)($_GET['edit'] ?? '');
if ($editId !== '' && isset($posts[$editCat])) {
    foreach ($posts[$editCat] as $p) {
        if ((string)($p['id'] ?? '') === $editId) {
            $editPost = $p;
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="hi">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin Panel — Digital Update Ranzu</title>
  <style>
    body { font-family: Arial, sans-serif; background:#f4f6f9; margin:0; color:#111827; }
    header { background:#0a1f44; color:#fff; padding:12px 18px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; }
    header a { color:#93c5fd; text-decoration:none; margin-left:12px; font-weight:bold; }
    .wrap { max-width:980px; margin:18px auto; padding:0 12px; }
    .card { background:#fff; border:1px solid #cbd5e1; padding:16px; border-radius:6px; margin-bottom:16px; }
    .grid { display:grid; grid-template-columns:1fr 1fr; gap:10px; }
    label { display:block; font-size:12px; font-weight:bold; margin-bottom:4px; color:#334155; }
    input, select, textarea { width:100%; padding:8px; border:1px solid #94a3b8; border-radius:4px; box-sizing:border-box; font-size:14px; }
    .full { grid-column:1 / -1; }
    button { background:#15803d; color:#fff; border:none; padding:10px 16px; border-radius:4px; font-weight:bold; cursor:pointer; }
    .msg { background:#dcfce7; border:1px solid #16a34a; color:#14532d; padding:10px; border-radius:4px; margin-bottom:12px; }
    .err { background:#fee2e2; border:1px solid #dc2626; color:#7f1d1d; padding:10px; border-radius:4px; margin-bottom:12px; }
    table { width:100%; border-collapse:collapse; font-size:13px; }
    th, td { border:1px solid #e2e8f0; padding:8px; text-align:left; }
    th { background:#f8fafc; }
    .edit-link { color:#1d4ed8; text-decoration:none; font-weight:bold; margin-right:10px; }
    .del-link { color:#b91c1c; text-decoration:none; font-weight:bold; }
    @media (max-width:700px){ .grid { grid-template-columns:1fr; } }
  </style>
</head>
<body>
  <header>
    <strong>Digital Update Ranzu — Admin</strong>
    <div>
      <a href="index.html" target="_blank" rel="noopener">View Site</a>
      <a href="?logout=1">Logout</a>
    </div>
  </header>

  <div class="wrap">
    <?php if ($msg): ?><div class="msg"><?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <?php if ($err): ?><div class="err"><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

    <!-- Add / Edit Form -->
    <form class="card" method="post">
      <h2 style="margin-top:0;"><?= $editPost ? 'अपडेट एडिट करें' : 'नया अपडेट जोड़ें' ?></h2>
      <?php if ($editPost): ?>
        <input type="hidden" name="id" value="<?= htmlspecialchars((string)$editPost['id'], ENT_QUOTES, 'UTF-8') ?>" />
        <input type="hidden" name="orig_category" value="<?= htmlspecialchars($editCat, ENT_QUOTES, 'UTF-8') ?>" />
      <?php endif; ?>

      <div class="grid">
        <div>
          <label>Category</label>
          <select name="category" required>
            <?php foreach ($categories as $k => $label): ?>
              <?php $selected = ($editPost && $editCat === $k) ? 'selected' : ''; ?>
              <option value="<?= htmlspecialchars($k, ENT_QUOTES, 'UTF-8') ?>" <?= $selected ?>>
                <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label>Title (शीर्षक)</label>
          <input type="text" name="title" value="<?= htmlspecialchars((string)($editPost['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required />
        </div>
        <div>
          <label>Important Dates</label>
          <input type="text" name="dates" value="<?= htmlspecialchars((string)($editPost['dates'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="Start / Last Date" />
        </div>
        <div>
          <label>Application Fee</label>
          <input type="text" name="fee" value="<?= htmlspecialchars((string)($editPost['fee'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="Gen/OBC/SC" />
        </div>
        <div>
          <label>Age Limit</label>
          <input type="text" name="age" value="<?= htmlspecialchars((string)($editPost['age'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="18–25 Years" />
        </div>
        <div>
          <label>Apply / Official URL</label>
          <input type="url" name="apply_url" value="<?= htmlspecialchars((string)($editPost['apply_url'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="https://..." />
        </div>
        <div>
          <label>Notification PDF URL</label>
          <input type="url" name="pdf_url" value="<?= htmlspecialchars((string)($editPost['pdf_url'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="https://..." />
        </div>
        <div class="full">
          <label>Short Information</label>
          <textarea name="short_info" rows="2" placeholder="संक्षिप्त जानकारी..."><?= htmlspecialchars((string)($editPost['short_info'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
        </div>
        <div class="full">
          <?php if ($editPost): ?>
            <button type="submit" name="update_post" value="1">Save Changes</button>
            <a href="admin.php" style="margin-left:12px;">Cancel Edit</a>
          <?php else: ?>
            <button type="submit" name="add_post" value="1">Publish Update</button>
          <?php endif; ?>
        </div>
      </div>
    </form>

    <!-- Live Search Box -->
    <div class="card" style="padding:12px 16px;">
      <input
        id="adminSearch"
        type="search"
        placeholder="मौजूद पोस्ट्स में खोजें (जैसे: SSC, UP Police, Admit Card)..."
        aria-label="Search existing posts"
      />
      <div id="adminSearchCount" style="font-size:12px;color:#475569;margin-top:6px;"></div>
    </div>

    <!-- Posts List by Category -->
    <?php foreach ($categories as $k => $label): ?>
      <div class="card post-category-card">
        <h3 style="margin-top:0;"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?> (<?= count($posts[$k]) ?>)</h3>
        <?php if (!$posts[$k]): ?>
          <p style="color:#64748b;margin:0;">कोई एंट्री नहीं है।</p>
        <?php else: ?>
          <table>
            <tr><th>Title</th><th style="width:140px;">Action</th></tr>
            <?php foreach ($posts[$k] as $item): ?>
              <tr>
                <td><?= htmlspecialchars((string)($item['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                <td>
                  <a class="edit-link" href="?cat=<?= urlencode($k) ?>&edit=<?= urlencode((string)($item['id'] ?? '')) ?>">Edit</a>
                  <a class="del-link" href="?cat=<?= urlencode($k) ?>&delete=<?= urlencode((string)($item['id'] ?? '')) ?>" onclick="return confirm('हटाना है?');">Delete</a>
                </td>
              </tr>
            <?php endforeach; ?>
          </table>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>

  <script>
    const searchInput   = document.getElementById('adminSearch');
    const countEl       = document.getElementById('adminSearchCount');
    const categoryCards = Array.from(document.querySelectorAll('.post-category-card'));

    function filterAdminPosts() {
      const q = searchInput.value.trim().toLowerCase();
      let visibleRows = 0;
      let totalRows   = 0;

      categoryCards.forEach(card => {
        const rows = Array.from(card.querySelectorAll('table tr')).slice(1);
        let cardMatches = 0;

        rows.forEach(row => {
          totalRows++;
          const text  = (row.cells[0]?.textContent || '').toLowerCase();
          const match = !q || text.includes(q);
          row.style.display = match ? '' : 'none';
          if (match) {
            cardMatches++;
            visibleRows++;
          }
        });

        card.style.display = (!q || cardMatches > 0 || rows.length === 0) ? '' : 'none';
      });

      countEl.textContent = q
        ? `${visibleRows} / ${totalRows} पोस्ट्स मिलीं`
        : `कुल ${totalRows} पोस्ट्स`;
    }

    searchInput.addEventListener('input', filterAdminPosts);
    filterAdminPosts();
  </script>
</body>
</html>
