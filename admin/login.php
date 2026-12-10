<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

$setup = !admin_exists();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $user = trim((string) ($_POST['user'] ?? ''));
    $pass = (string) ($_POST['pass'] ?? '');

    if ($setup) {
        if (strlen($user) < 3) {
            $error = 'O usuário precisa ter pelo menos 3 caracteres.';
        } elseif (strlen($pass) < 8) {
            $error = 'A senha precisa ter pelo menos 8 caracteres.';
        } elseif ($pass !== ($_POST['pass2'] ?? '')) {
            $error = 'As senhas não conferem.';
        } else {
            save_data('admin', ['user' => $user, 'hash' => password_hash($pass, PASSWORD_DEFAULT)]);
            session_regenerate_id(true);
            $_SESSION['admin'] = $user;
            header('Location: index.php');
            exit;
        }
    } else {
        // Limite simples de tentativas por sessão.
        $_SESSION['tries'] = ($_SESSION['tries'] ?? 0);
        if ($_SESSION['tries'] >= 5 && time() - ($_SESSION['last_try'] ?? 0) < 300) {
            $error = 'Muitas tentativas. Aguarde 5 minutos.';
        } else {
            $a = load_data('admin');
            if (hash_equals((string) $a['user'], $user) && password_verify($pass, (string) $a['hash'])) {
                session_regenerate_id(true);
                $_SESSION['admin'] = $user;
                unset($_SESSION['tries'], $_SESSION['last_try']);
                header('Location: index.php');
                exit;
            }
            $_SESSION['tries']++;
            $_SESSION['last_try'] = time();
            $error = 'Usuário ou senha incorretos.';
        }
    }
}
if (is_logged_in() && !$setup) { header('Location: index.php'); exit; }
$pageTitle = 'Painel — ' . setting('company', 'Linares Decor');
?>
<!doctype html>
<html lang="pt-BR">
<head>
<title><?= e($pageTitle) ?></title>
<meta name="robots" content="noindex">
<?php include dirname(__DIR__) . '/includes/head.php'; ?>
</head>
<body class="bg-ink text-cream min-h-svh grid lg:grid-cols-2">
  <div class="hidden lg:block relative">
    <img src="<?= e(admin_img(setting('hero_image'))) ?>" onerror="this.remove()" alt="" class="absolute inset-0 size-full object-cover opacity-60">
    <div class="absolute inset-0 bg-gradient-to-t from-ink to-transparent"></div>
    <div class="absolute bottom-12 left-12">
      <p class="label-mono text-clay mb-5">Área administrativa</p>
      <?= logo_full(setting('company', 'Linares Decor'), 'lg', '../') ?>
    </div>
  </div>
  <main class="flex items-center justify-center p-6">
    <form method="post" class="w-full max-w-sm">
      <?= csrf_field() ?>
      <p class="label-mono text-clay mb-3"><?= $setup ? 'Primeiro acesso' : 'Entrar' ?></p>
      <h1 class="font-display font-bold text-3xl mb-2"><?= $setup ? 'Crie o acesso do painel' : 'Painel de conteúdo' ?></h1>
      <p class="text-cream/60 mb-8 text-sm"><?= $setup ? 'Defina o usuário e a senha que serão usados para gerenciar o site.' : 'Gerencie trabalhos, serviços e informações do site.' ?></p>
      <?php if ($error): ?><p class="mb-6 border border-red-400/40 bg-red-500/10 text-red-200 px-4 py-3 text-sm"><?= e($error) ?></p><?php endif; ?>
      <label class="block mb-5"><span class="label-mono text-stone">Usuário</span>
        <input name="user" required autocomplete="username" value="<?= e($_POST['user'] ?? '') ?>" class="mt-2 w-full bg-ink-2 border border-white/15 px-4 py-3 outline-none focus:border-clay"></label>
      <label class="block mb-5"><span class="label-mono text-stone">Senha</span>
        <input type="password" name="pass" required autocomplete="<?= $setup ? 'new-password' : 'current-password' ?>" class="mt-2 w-full bg-ink-2 border border-white/15 px-4 py-3 outline-none focus:border-clay"></label>
      <?php if ($setup): ?>
      <label class="block mb-5"><span class="label-mono text-stone">Repita a senha</span>
        <input type="password" name="pass2" required autocomplete="new-password" class="mt-2 w-full bg-ink-2 border border-white/15 px-4 py-3 outline-none focus:border-clay"></label>
      <?php endif; ?>
      <button class="w-full bg-cream text-ink py-3.5 label-mono font-semibold hover:bg-clay transition mt-2"><?= $setup ? 'Criar acesso' : 'Entrar' ?></button>
      <a href="../" class="block text-center label-mono text-cream/50 hover:text-cream mt-6">← Voltar ao site</a>
    </form>
  </main>
</body>
</html>
