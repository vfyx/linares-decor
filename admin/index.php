<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
if (!admin_exists()) { header('Location: login.php'); exit; }
require_login();

$page = preg_replace('/[^a-z_]/', '', (string) ($_GET['p'] ?? 'dashboard'));
$cats = categories();

function flash(string $msg, string $type = 'ok'): void { $_SESSION['flash'][] = [$type, $msg]; }
function go(string $to): never { header('Location: index.php?' . $to); exit; }
function post(string $k): string { return trim((string) ($_POST[$k] ?? '')); }
function find_index(array $list, string $id): ?int {
    foreach ($list as $i => $it) if (($it['id'] ?? '') === $id) return $i;
    return null;
}

/* ======================= AÇÕES (POST) ======================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = post('action');
    $errors = [];

    switch ($action) {
        case 'save_project': {
            $list = load_data('projects');
            $id = post('id');
            $idx = $id !== '' ? find_index($list, $id) : null;
            $old = $idx !== null ? $list[$idx] : ['id' => new_id(), 'images' => []];

            $keep = array_values(array_filter((array) ($_POST['images_keep'] ?? []), fn($src) => in_array($src, $old['images'], true)));
            foreach (array_diff($old['images'], $keep) as $removed) delete_upload($removed);
            foreach (files_list('images') as $f) if ($src = save_upload($f, $errors)) $keep[] = $src;

            // Foto opcional de "antes" (o "depois" é a capa).
            $before = (string) ($old['before'] ?? '');
            if (!empty($_POST['before_remove']) && $before !== '') { delete_upload($before); $before = ''; }
            foreach (files_list('before') as $f) {
                if ($src = save_upload($f, $errors)) { if ($before !== '') delete_upload($before); $before = $src; }
            }

            $item = [
                'id' => $old['id'],
                'title' => post('title') ?: 'Sem título',
                'category' => isset($cats[post('category')]) ? post('category') : 'outros',
                'location' => post('location'),
                'description' => post('description'),
                'images' => $keep,
                'before' => $before,
                'featured' => !empty($_POST['featured']),
                'date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', post('date')) ? post('date') : date('Y-m-d'),
            ];
            if ($idx !== null) $list[$idx] = $item; else array_unshift($list, $item);
            save_data('projects', $list);
            foreach ($errors as $er) flash($er, 'err');
            flash('Trabalho salvo.');
            go('p=project&id=' . $item['id']);
        }
        case 'delete_project': {
            $list = load_data('projects');
            if (($i = find_index($list, post('id'))) !== null) {
                foreach ($list[$i]['images'] as $src) delete_upload($src);
                delete_upload($list[$i]['before'] ?? '');
                array_splice($list, $i, 1);
                save_data('projects', $list);
                flash('Trabalho excluído.');
            }
            go('p=projects');
        }
        case 'toggle_featured': {
            $list = load_data('projects');
            if (($i = find_index($list, post('id'))) !== null) {
                $list[$i]['featured'] = empty($list[$i]['featured']);
                save_data('projects', $list);
            }
            go('p=projects');
        }
        case 'save_service': {
            $list = load_data('services');
            $id = post('id');
            $idx = $id !== '' ? find_index($list, $id) : null;
            $old = $idx !== null ? $list[$idx] : ['id' => new_id(), 'image' => ''];
            $image = $old['image'] ?? '';
            if (!empty($_POST['remove_image'])) { delete_upload($image); $image = ''; }
            $files = files_list('image');
            if ($files && ($src = save_upload($files[0], $errors))) { delete_upload($image); $image = $src; }
            $item = [
                'id' => $old['id'],
                'title' => post('title') ?: 'Serviço',
                'subtitle' => post('subtitle'),
                'text' => post('text'),
                'image' => $image,
                'order' => (int) post('order'),
            ];
            if ($idx !== null) $list[$idx] = $item; else $list[] = $item;
            save_data('services', $list);
            foreach ($errors as $er) flash($er, 'err');
            flash('Serviço salvo.');
            go('p=services');
        }
        case 'delete_service': {
            $list = load_data('services');
            if (($i = find_index($list, post('id'))) !== null) {
                delete_upload($list[$i]['image'] ?? '');
                array_splice($list, $i, 1);
                save_data('services', $list);
                flash('Serviço excluído.');
            }
            go('p=services');
        }
        case 'save_testimonial': {
            $list = load_data('testimonials');
            $id = post('id');
            $idx = $id !== '' ? find_index($list, $id) : null;
            $item = [
                'id' => $idx !== null ? $list[$idx]['id'] : new_id(),
                'name' => post('name') ?: 'Cliente',
                'place' => post('place'),
                'text' => post('text'),
                'rating' => max(1, min(5, (int) post('rating') ?: 5)),
            ];
            if ($idx !== null) $list[$idx] = $item; else $list[] = $item;
            save_data('testimonials', $list);
            flash('Depoimento salvo.');
            go('p=testimonials');
        }
        case 'delete_testimonial': {
            $list = load_data('testimonials');
            if (($i = find_index($list, post('id'))) !== null) { array_splice($list, $i, 1); save_data('testimonials', $list); flash('Depoimento excluído.'); }
            go('p=testimonials');
        }
        case 'save_settings': {
            $s = load_data('settings');
            $fields = ['company','tagline','whatsapp','phone','email','address','city','hours','instagram','facebook','region',
                'hero_title_1','hero_title_2','hero_subtitle','about_title','about_text',
                'notice','wa_default_message'];
            foreach ($fields as $f) $s[$f] = post($f);
            $s['whatsapp'] = preg_replace('/\D/', '', $s['whatsapp']);
            if (strlen($s['whatsapp']) <= 11 && $s['whatsapp'] !== '') $s['whatsapp'] = '55' . $s['whatsapp'];
            foreach (['hero_image', 'about_image'] as $imgField) {
                $files = files_list($imgField);
                if ($files && ($src = save_upload($files[0], $errors))) { delete_upload($s[$imgField] ?? ''); $s[$imgField] = $src; }
            }
            save_data('settings', $s);
            foreach ($errors as $er) flash($er, 'err');
            flash('Informações do site atualizadas.');
            go('p=settings');
        }
        case 'change_password': {
            $a = load_data('admin');
            if (!password_verify((string) ($_POST['current'] ?? ''), (string) $a['hash'])) flash('Senha atual incorreta.', 'err');
            elseif (strlen((string) ($_POST['new'] ?? '')) < 8) flash('A nova senha precisa ter pelo menos 8 caracteres.', 'err');
            elseif ($_POST['new'] !== ($_POST['new2'] ?? '')) flash('As senhas novas não conferem.', 'err');
            else {
                $a['hash'] = password_hash((string) $_POST['new'], PASSWORD_DEFAULT);
                if (post('user') !== '') { $a['user'] = post('user'); $_SESSION['admin'] = $a['user']; }
                save_data('admin', $a);
                flash('Acesso atualizado.');
            }
            go('p=account');
        }
    }
    go('p=dashboard');
}

/* ======================= VISUAL ======================= */
$projects = load_data('projects');
usort($projects, fn($a, $b) => strcmp($b['date'] ?? '', $a['date'] ?? ''));
$services = load_data('services');
usort($services, fn($a, $b) => ($a['order'] ?? 0) <=> ($b['order'] ?? 0));
$testimonials = load_data('testimonials');
$s = settings();
$flashes = $_SESSION['flash'] ?? [];
unset($_SESSION['flash']);

$nav = [
    'dashboard' => 'Visão geral',
    'projects' => 'Trabalhos',
    'services' => 'Serviços',
    'testimonials' => 'Depoimentos',
    'settings' => 'Informações do site',
    'account' => 'Acesso',
];
$active = in_array($page, ['project'], true) ? 'projects' : $page;
$pageTitle = 'Painel — ' . setting('company');

$input = 'mt-2 w-full bg-ink border border-white/15 px-4 py-3 outline-none focus:border-clay transition';
$btn = 'inline-flex items-center justify-center gap-2 bg-cream text-ink px-5 py-3 label-mono font-semibold hover:bg-clay transition';
$btnGhost = 'inline-flex items-center justify-center gap-2 border border-white/20 px-4 py-2.5 label-mono hover:border-cream transition';
$card = 'bg-ink-2 border border-white/10';

function field(string $label, string $name, string $value, string $cls, string $type = 'text', string $hint = ''): string {
    $h = $hint ? '<span class="block text-xs text-stone mt-1.5">' . e($hint) . '</span>' : '';
    if ($type === 'textarea') {
        return '<label class="block"><span class="label-mono text-stone">' . e($label) . '</span><textarea name="' . e($name) . '" rows="4" class="' . $cls . '">' . e($value) . '</textarea>' . $h . '</label>';
    }
    return '<label class="block"><span class="label-mono text-stone">' . e($label) . '</span><input type="' . e($type) . '" name="' . e($name) . '" value="' . e($value) . '" class="' . $cls . '">' . $h . '</label>';
}
?>
<!doctype html>
<html lang="pt-BR">
<head>
<title><?= e($pageTitle) ?></title>
<meta name="robots" content="noindex">
<?php include dirname(__DIR__) . '/includes/head.php'; ?>
</head>
<body class="bg-ink text-cream min-h-svh lg:grid lg:grid-cols-[260px_1fr]">

<aside class="lg:sticky lg:top-0 lg:h-svh border-b lg:border-b-0 lg:border-r border-white/10 bg-ink-2 flex flex-col">
  <div class="p-6 border-b border-white/10 flex items-center justify-between lg:block">
    <div>
      <?= logo_full(setting('company'), 'sm', '../') ?>
      <p class="label-mono text-[9px] text-stone mt-3 hidden lg:block">Painel administrativo</p>
    </div>
    <a href="../" target="_blank" class="lg:hidden label-mono text-cream/60">Ver site ↗</a>
  </div>
  <nav class="flex lg:flex-col overflow-x-auto p-3 gap-1 label-mono">
    <?php foreach ($nav as $key => $label): ?>
    <a href="?p=<?= $key ?>" class="shrink-0 px-4 py-3 <?= $active === $key ? 'bg-cream text-ink' : 'text-cream/70 hover:bg-white/5' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="mt-auto p-6 border-t border-white/10 hidden lg:block space-y-3 label-mono text-cream/60">
    <a href="../" target="_blank" class="block hover:text-cream">Ver site ↗</a>
    <a href="logout.php" class="block hover:text-cream">Sair (<?= e($_SESSION['admin']) ?>)</a>
  </div>
</aside>

<main class="p-5 sm:p-8 lg:p-12 max-w-6xl w-full">
  <?php foreach ($flashes as [$type, $msg]): ?>
  <p class="mb-4 px-4 py-3 text-sm border <?= $type === 'err' ? 'border-red-400/40 bg-red-500/10 text-red-200' : 'border-wa/40 bg-wa/10 text-green-200' ?>"><?= e($msg) ?></p>
  <?php endforeach; ?>

<?php /* ---------------- VISÃO GERAL ---------------- */ if ($page === 'dashboard'): ?>
  <p class="label-mono text-clay mb-2">Olá, <?= e($_SESSION['admin']) ?></p>
  <h1 class="font-display font-bold text-4xl mb-10">Visão geral</h1>
  <div class="grid sm:grid-cols-3 gap-4 mb-10">
    <?php foreach ([['Trabalhos publicados', count($projects), 'projects'], ['Serviços', count($services), 'services'], ['Depoimentos', count($testimonials), 'testimonials']] as [$l, $n, $p]): ?>
    <a href="?p=<?= $p ?>" class="<?= $card ?> p-6 hover:border-clay transition">
      <p class="font-display text-5xl font-bold"><?= $n ?></p>
      <p class="label-mono text-stone mt-2"><?= e($l) ?></p>
    </a>
    <?php endforeach; ?>
  </div>
  <div class="grid md:grid-cols-2 gap-4">
    <a href="?p=project" class="<?= $card ?> p-8 hover:border-clay transition group">
      <p class="label-mono text-clay mb-3">Ação rápida</p>
      <p class="font-display text-2xl font-bold">+ Adicionar novo trabalho</p>
      <p class="text-cream/60 mt-2 text-sm">Envie as fotos de um serviço concluído para aparecer na galeria do site.</p>
    </a>
    <a href="?p=settings" class="<?= $card ?> p-8 hover:border-clay transition">
      <p class="label-mono text-clay mb-3">Ação rápida</p>
      <p class="font-display text-2xl font-bold">Editar informações</p>
      <p class="text-cream/60 mt-2 text-sm">Telefone, WhatsApp, endereço, horário, textos e fotos da página inicial, aviso no topo.</p>
    </a>
  </div>

<?php /* ---------------- LISTA DE TRABALHOS ---------------- */ elseif ($page === 'projects'): ?>
  <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
    <div><p class="label-mono text-clay mb-2">Galeria</p><h1 class="font-display font-bold text-4xl">Trabalhos</h1></div>
    <a href="?p=project" class="<?= $btn ?>">+ Novo trabalho</a>
  </div>
  <?php if (!$projects): ?><p class="<?= $card ?> p-10 text-center text-cream/60">Nenhum trabalho ainda. Clique em “Novo trabalho”.</p><?php endif; ?>
  <div class="grid gap-3">
    <?php foreach ($projects as $p): ?>
    <div class="<?= $card ?> flex items-center gap-4 p-3 pr-4">
      <a href="?p=project&id=<?= e($p['id']) ?>" class="shrink-0 size-20 bg-ink overflow-hidden">
        <?php if (!empty($p['images'][0])): ?><img src="<?= e(admin_img($p['images'][0])) ?>" alt="" class="size-full object-cover"><?php endif; ?>
      </a>
      <div class="flex-1 min-w-0">
        <a href="?p=project&id=<?= e($p['id']) ?>" class="font-semibold hover:text-clay block truncate"><?= e($p['title']) ?></a>
        <p class="label-mono text-stone mt-1"><?= e($cats[$p['category']] ?? 'Outros') ?> · <?= count($p['images']) ?> foto(s) · <?= e(date('d/m/Y', strtotime($p['date'] ?? 'now'))) ?></p>
      </div>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_featured"><input type="hidden" name="id" value="<?= e($p['id']) ?>">
        <button title="Aparece primeiro na galeria" class="label-mono px-3 py-2 border <?= !empty($p['featured']) ? 'border-clay text-clay' : 'border-white/15 text-cream/40' ?>">★ <span class="hidden sm:inline">Destaque</span></button>
      </form>
      <a href="?p=project&id=<?= e($p['id']) ?>" class="<?= $btnGhost ?>">Editar</a>
    </div>
    <?php endforeach; ?>
  </div>

<?php /* ---------------- EDITAR TRABALHO ---------------- */ elseif ($page === 'project'):
  $id = (string) ($_GET['id'] ?? '');
  $i = $id !== '' ? find_index($projects, $id) : null;
  $p = $i !== null ? $projects[$i] : ['id' => '', 'title' => '', 'category' => 'cortinas', 'location' => 'Itanhaém, SP', 'description' => '', 'images' => [], 'featured' => false, 'date' => date('Y-m-d')];
?>
  <a href="?p=projects" class="label-mono text-cream/60 hover:text-cream">← Trabalhos</a>
  <h1 class="font-display font-bold text-4xl mt-3 mb-8"><?= $p['id'] ? 'Editar trabalho' : 'Novo trabalho' ?></h1>

  <form method="post" enctype="multipart/form-data" class="grid lg:grid-cols-5 gap-6">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save_project">
    <input type="hidden" name="id" value="<?= e($p['id']) ?>">
    <div class="lg:col-span-3 <?= $card ?> p-6 space-y-5">
      <?= field('Título', 'title', $p['title'], $input) ?>
      <div class="grid sm:grid-cols-2 gap-5">
        <label class="block"><span class="label-mono text-stone">Categoria</span>
          <select name="category" class="<?= $input ?>">
            <?php foreach ($cats as $k => $l): ?><option value="<?= e($k) ?>" <?= $p['category'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
          </select></label>
        <?= field('Data', 'date', $p['date'], $input, 'date') ?>
      </div>
      <?= field('Local', 'location', $p['location'], $input, 'text', 'Ex.: Itanhaém, SP') ?>
      <?= field('Descrição', 'description', $p['description'], $input, 'textarea') ?>
      <label class="flex items-center gap-3 cursor-pointer">
        <input type="checkbox" name="featured" value="1" <?= !empty($p['featured']) ? 'checked' : '' ?> class="size-5 accent-[#b8794f]">
        <span><strong>Destaque</strong>: aparece primeiro na galeria (o mais recente fica grande)</span>
      </label>
    </div>

    <div class="lg:col-span-2 <?= $card ?> p-6">
      <p class="label-mono text-stone mb-3">Fotos <span class="normal-case tracking-normal">(a primeira é a capa)</span></p>
      <div id="imgList" class="grid grid-cols-2 gap-3 mb-4">
        <?php foreach ($p['images'] as $src): ?>
        <div class="img-item relative group aspect-square bg-ink overflow-hidden">
          <input type="hidden" name="images_keep[]" value="<?= e($src) ?>">
          <img src="<?= e(admin_img($src)) ?>" alt="" class="size-full object-cover">
          <span class="cover-tag absolute top-2 left-2 bg-clay text-ink label-mono text-[9px] px-2 py-0.5 hidden">Capa</span>
          <div class="absolute inset-x-0 bottom-0 flex bg-ink/85 label-mono text-[10px]">
            <button type="button" class="js-cover flex-1 py-2 hover:bg-cream hover:text-ink">Capa</button>
            <button type="button" class="js-remove flex-1 py-2 hover:bg-red-500">Remover</button>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <label class="block border border-dashed border-white/25 hover:border-clay p-6 text-center cursor-pointer transition">
        <input id="newImages" type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple class="sr-only">
        <span class="label-mono">+ Adicionar fotos</span>
        <span class="block text-xs text-stone mt-1">JPG, PNG ou WEBP. Pode ser direto do celular: fotos grandes são reduzidas sozinhas.</span>
      </label>
      <div id="newPreview" class="grid grid-cols-3 gap-2 mt-3"></div>

      <div class="mt-8 pt-6 border-t border-white/10">
        <p class="label-mono text-stone mb-1">Foto de antes <span class="normal-case tracking-normal">(opcional)</span></p>
        <p class="text-xs text-stone mb-3">Ideal para manutenção e reformas. No site aparece um comparador “antes e depois” com a capa. Use fotos tiradas do mesmo ângulo.</p>
        <?php if (!empty($p['before'])): ?>
        <img src="<?= e(admin_img($p['before'])) ?>" alt="Foto de antes" class="w-full aspect-[4/3] object-cover mb-3">
        <label class="flex items-center gap-2 text-sm mb-3 cursor-pointer"><input type="checkbox" name="before_remove" value="1" class="accent-[#b8794f]"> Remover foto de antes</label>
        <?php endif; ?>
        <input type="file" name="before" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm text-stone file:mr-3 file:border-0 file:bg-cream file:text-ink file:px-3 file:py-2 file:cursor-pointer">
      </div>
    </div>

    <div class="lg:col-span-5 flex flex-wrap gap-3 justify-between">
      <button class="<?= $btn ?>">Salvar trabalho</button>
    </div>
  </form>
  <?php if ($p['id']): ?>
  <form method="post" class="mt-4" onsubmit="return confirm('Excluir este trabalho e suas fotos? Isso não pode ser desfeito.')">
    <?= csrf_field() ?><input type="hidden" name="action" value="delete_project"><input type="hidden" name="id" value="<?= e($p['id']) ?>">
    <button class="label-mono text-red-300/80 hover:text-red-300">Excluir trabalho</button>
  </form>
  <?php endif; ?>

<?php /* ---------------- SERVIÇOS ---------------- */ elseif ($page === 'services'):
  $editId = (string) ($_GET['id'] ?? '');
?>
  <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
    <div><p class="label-mono text-clay mb-2">Página inicial</p><h1 class="font-display font-bold text-4xl">Serviços</h1></div>
    <a href="?p=services&id=new#form" class="<?= $btn ?>">+ Novo serviço</a>
  </div>
  <div class="grid gap-3 mb-10">
    <?php foreach ($services as $sv): ?>
    <div class="<?= $card ?> flex items-center gap-4 p-3 pr-4">
      <div class="shrink-0 size-16 bg-ink overflow-hidden"><?php if (!empty($sv['image'])): ?><img src="<?= e(admin_img($sv['image'])) ?>" alt="" class="size-full object-cover"><?php endif; ?></div>
      <div class="flex-1 min-w-0">
        <p class="font-semibold truncate"><?= e($sv['title']) ?></p>
        <p class="label-mono text-stone mt-1 truncate">Ordem <?= (int) $sv['order'] ?> · <?= e($sv['subtitle']) ?></p>
      </div>
      <a href="?p=services&id=<?= e($sv['id']) ?>#form" class="<?= $btnGhost ?>">Editar</a>
    </div>
    <?php endforeach; ?>
  </div>
  <?php if ($editId !== ''):
    $i = find_index($services, $editId);
    $sv = $i !== null ? $services[$i] : ['id' => '', 'title' => '', 'subtitle' => '', 'text' => '', 'image' => '', 'order' => count($services) + 1];
  ?>
  <form id="form" method="post" enctype="multipart/form-data" class="<?= $card ?> p-6 grid md:grid-cols-3 gap-6">
    <?= csrf_field() ?><input type="hidden" name="action" value="save_service"><input type="hidden" name="id" value="<?= e($sv['id']) ?>">
    <div class="md:col-span-2 space-y-5">
      <p class="font-display text-2xl font-bold"><?= $sv['id'] ? 'Editar: ' . e($sv['title']) : 'Novo serviço' ?></p>
      <div class="grid sm:grid-cols-[1fr_120px] gap-5">
        <?= field('Nome do serviço', 'title', $sv['title'], $input) ?>
        <?= field('Ordem', 'order', (string) $sv['order'], $input, 'number') ?>
      </div>
      <?= field('Subtítulo', 'subtitle', $sv['subtitle'], $input) ?>
      <?= field('Descrição', 'text', $sv['text'], $input, 'textarea') ?>
    </div>
    <div>
      <p class="label-mono text-stone mb-2">Foto</p>
      <?php if (!empty($sv['image'])): ?>
      <img src="<?= e(admin_img($sv['image'])) ?>" alt="" class="w-full aspect-[4/3] object-cover mb-3">
      <label class="flex items-center gap-2 text-sm mb-3"><input type="checkbox" name="remove_image" value="1"> Remover foto</label>
      <?php endif; ?>
      <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm file:mr-3 file:border-0 file:bg-cream file:text-ink file:px-4 file:py-2 file:font-mono file:text-xs file:uppercase">
    </div>
    <div class="md:col-span-3 flex flex-wrap items-center gap-4">
      <button class="<?= $btn ?>">Salvar serviço</button>
      <a href="?p=services" class="label-mono text-cream/60 hover:text-cream">Cancelar</a>
    </div>
  </form>
  <?php if ($sv['id']): ?>
  <form method="post" class="mt-4" onsubmit="return confirm('Excluir este serviço?')">
    <?= csrf_field() ?><input type="hidden" name="action" value="delete_service"><input type="hidden" name="id" value="<?= e($sv['id']) ?>">
    <button class="label-mono text-red-300/80 hover:text-red-300">Excluir serviço</button>
  </form>
  <?php endif; endif; ?>

<?php /* ---------------- DEPOIMENTOS ---------------- */ elseif ($page === 'testimonials'):
  $editId = (string) ($_GET['id'] ?? '');
  $i = $editId !== '' ? find_index($testimonials, $editId) : null;
  $t = $i !== null ? $testimonials[$i] : ['id' => '', 'name' => '', 'place' => '', 'text' => '', 'rating' => 5];
?>
  <p class="label-mono text-clay mb-2">Página inicial</p>
  <h1 class="font-display font-bold text-4xl mb-3">Depoimentos</h1>
  <p class="text-cream/60 mb-8 max-w-2xl">Adicione comentários reais de clientes (por exemplo, avaliações do Google ou mensagens que eles autorizaram). A seção só aparece no site quando houver pelo menos um depoimento.</p>
  <div class="grid lg:grid-cols-2 gap-6">
    <form method="post" class="<?= $card ?> p-6 space-y-5 self-start">
      <?= csrf_field() ?><input type="hidden" name="action" value="save_testimonial"><input type="hidden" name="id" value="<?= e($t['id']) ?>">
      <p class="font-display text-2xl font-bold"><?= $t['id'] ? 'Editar depoimento' : 'Novo depoimento' ?></p>
      <div class="grid sm:grid-cols-2 gap-5">
        <?= field('Nome do cliente', 'name', $t['name'], $input) ?>
        <?= field('Bairro / cidade', 'place', $t['place'], $input) ?>
      </div>
      <?= field('Depoimento', 'text', $t['text'], $input, 'textarea') ?>
      <label class="block"><span class="label-mono text-stone">Nota</span>
        <select name="rating" class="<?= $input ?>"><?php for ($r = 5; $r >= 1; $r--): ?><option value="<?= $r ?>" <?= (int) $t['rating'] === $r ? 'selected' : '' ?>><?= str_repeat('★', $r) ?></option><?php endfor; ?></select></label>
      <div class="flex gap-4 items-center"><button class="<?= $btn ?>">Salvar</button><?php if ($t['id']): ?><a href="?p=testimonials" class="label-mono text-cream/60">Cancelar</a><?php endif; ?></div>
    </form>
    <div class="space-y-3">
      <?php if (!$testimonials): ?><p class="<?= $card ?> p-8 text-cream/50 text-center">Nenhum depoimento ainda.</p><?php endif; ?>
      <?php foreach ($testimonials as $tt): ?>
      <div class="<?= $card ?> p-5">
        <p class="text-clay text-sm"><?= str_repeat('★', (int) $tt['rating']) ?></p>
        <p class="text-cream/80 my-2">“<?= e($tt['text']) ?>”</p>
        <div class="flex items-center justify-between gap-3">
          <p class="label-mono text-stone"><?= e($tt['name']) ?><?= $tt['place'] ? ' · ' . e($tt['place']) : '' ?></p>
          <div class="flex gap-2">
            <a href="?p=testimonials&id=<?= e($tt['id']) ?>" class="<?= $btnGhost ?>">Editar</a>
            <form method="post" onsubmit="return confirm('Excluir depoimento?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete_testimonial"><input type="hidden" name="id" value="<?= e($tt['id']) ?>"><button class="<?= $btnGhost ?> text-red-300">Excluir</button></form>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

<?php /* ---------------- CONFIGURAÇÕES ---------------- */ elseif ($page === 'settings'): ?>
  <p class="label-mono text-clay mb-2">Site</p>
  <h1 class="font-display font-bold text-4xl mb-8">Informações do site</h1>
  <form method="post" enctype="multipart/form-data" class="space-y-6">
    <?= csrf_field() ?><input type="hidden" name="action" value="save_settings">

    <section class="<?= $card ?> p-6">
      <p class="font-display text-xl font-bold mb-5">Aviso no topo do site</p>
      <?= field('Texto do aviso (deixe vazio para esconder)', 'notice', $s['notice'] ?? '', $input, 'text', 'Ex.: Férias coletivas — voltamos dia 20/01. Atendimento pelo WhatsApp normalmente.') ?>
    </section>

    <section class="<?= $card ?> p-6 grid md:grid-cols-2 gap-5">
      <p class="md:col-span-2 font-display text-xl font-bold">Empresa e contato</p>
      <?= field('Nome da empresa', 'company', $s['company'] ?? '', $input) ?>
      <?= field('Frase curta', 'tagline', $s['tagline'] ?? '', $input) ?>
      <?= field('WhatsApp (com DDD)', 'whatsapp', $s['whatsapp'] ?? '', $input, 'text', 'Só números. Ex.: 13997455425') ?>
      <?= field('Telefone exibido', 'phone', $s['phone'] ?? '', $input) ?>
      <?= field('Endereço', 'address', $s['address'] ?? '', $input) ?>
      <?= field('Cidade / CEP', 'city', $s['city'] ?? '', $input) ?>
      <?= field('Horário de funcionamento', 'hours', $s['hours'] ?? '', $input) ?>
      <?= field('E-mail (opcional)', 'email', $s['email'] ?? '', $input, 'email') ?>
      <?= field('Link do Instagram (opcional)', 'instagram', $s['instagram'] ?? '', $input, 'url') ?>
      <?= field('Link do Facebook (opcional)', 'facebook', $s['facebook'] ?? '', $input, 'url') ?>
      <div class="md:col-span-2"><?= field('Mensagem padrão do WhatsApp', 'wa_default_message', $s['wa_default_message'] ?? '', $input) ?></div>
    </section>

    <section class="<?= $card ?> p-6 grid md:grid-cols-2 gap-5">
      <p class="md:col-span-2 font-display text-xl font-bold">Topo da página (hero)</p>
      <?= field('Título — linha 1', 'hero_title_1', $s['hero_title_1'] ?? '', $input) ?>
      <?= field('Título — linha 2 (em itálico)', 'hero_title_2', $s['hero_title_2'] ?? '', $input) ?>
      <?= field('Faixa superior (região)', 'region', $s['region'] ?? '', $input) ?>
      <div></div>
      <div class="md:col-span-2"><?= field('Texto de apresentação', 'hero_subtitle', $s['hero_subtitle'] ?? '', $input, 'textarea') ?></div>
      <div class="md:col-span-2">
        <p class="label-mono text-stone mb-2">Foto de fundo</p>
        <div class="flex flex-wrap items-center gap-4">
          <?php if (!empty($s['hero_image'])): ?><img src="<?= e(admin_img($s['hero_image'])) ?>" alt="" class="h-24 aspect-video object-cover"><?php endif; ?>
          <input type="file" name="hero_image" accept="image/jpeg,image/png,image/webp" class="text-sm file:mr-3 file:border-0 file:bg-cream file:text-ink file:px-4 file:py-2 file:font-mono file:text-xs file:uppercase">
        </div>
      </div>
    </section>

    <section class="<?= $card ?> p-6 grid md:grid-cols-2 gap-5">
      <p class="md:col-span-2 font-display text-xl font-bold">Sobre a empresa</p>
      <div class="md:col-span-2"><?= field('Título', 'about_title', $s['about_title'] ?? '', $input) ?></div>
      <div class="md:col-span-2"><?= field('Texto', 'about_text', $s['about_text'] ?? '', $input, 'textarea') ?></div>
      <div class="md:col-span-2">
        <p class="label-mono text-stone mb-1">Foto da loja ou da equipe</p>
        <p class="text-xs text-stone mb-3">Ex.: fachada, equipe ou uma instalação em andamento. Sem foto, a seção mostra só o texto.</p>
        <div class="flex flex-wrap items-center gap-4">
          <?php if (!empty($s['about_image'])): ?><img src="<?= e(admin_img($s['about_image'])) ?>" alt="" class="h-24 aspect-[4/5] object-cover"><?php endif; ?>
          <input type="file" name="about_image" accept="image/jpeg,image/png,image/webp" class="text-sm file:mr-3 file:border-0 file:bg-cream file:text-ink file:px-4 file:py-2 file:font-mono file:text-xs file:uppercase">
        </div>
      </div>
    </section>

    <div class="sticky bottom-4"><button class="<?= $btn ?> shadow-2xl">Salvar alterações</button></div>
  </form>

<?php /* ---------------- ACESSO ---------------- */ elseif ($page === 'account'): ?>
  <p class="label-mono text-clay mb-2">Segurança</p>
  <h1 class="font-display font-bold text-4xl mb-8">Acesso ao painel</h1>
  <form method="post" class="<?= $card ?> p-6 space-y-5 max-w-md">
    <?= csrf_field() ?><input type="hidden" name="action" value="change_password">
    <?= field('Usuário', 'user', (string) $_SESSION['admin'], $input) ?>
    <?= field('Senha atual', 'current', '', $input, 'password') ?>
    <?= field('Nova senha (mín. 8 caracteres)', 'new', '', $input, 'password') ?>
    <?= field('Repita a nova senha', 'new2', '', $input, 'password') ?>
    <button class="<?= $btn ?>">Atualizar acesso</button>
  </form>
  <a href="logout.php" class="inline-block mt-8 label-mono text-cream/60 hover:text-cream lg:hidden">Sair</a>

<?php else: ?>
  <p>Página não encontrada. <a class="underline" href="?p=dashboard">Voltar</a></p>
<?php endif; ?>
</main>

<script>
  // Fotos do trabalho: definir capa, remover, pré-visualizar novas.
  const list = document.getElementById('imgList');
  const markCover = () => list?.querySelectorAll('.img-item').forEach((el, i) => el.querySelector('.cover-tag').classList.toggle('hidden', i !== 0));
  list?.addEventListener('click', e => {
    const item = e.target.closest('.img-item');
    if (!item) return;
    if (e.target.closest('.js-remove')) item.remove();
    if (e.target.closest('.js-cover')) list.prepend(item);
    markCover();
  });
  markCover();

  // Reduz as fotos no próprio aparelho antes de enviar: vai mais rápido e não esbarra no limite da hospedagem.
  const MAX_SIDE = 2000;
  const shrink = async (file) => {
    if (!/^image\/(jpeg|png|webp)$/.test(file.type)) return file;
    try {
      const bmp = await createImageBitmap(file, { imageOrientation: 'from-image' });
      const ratio = Math.min(1, MAX_SIDE / Math.max(bmp.width, bmp.height));
      if (ratio === 1 && file.size < 1500000) return file;
      const c = document.createElement('canvas');
      c.width = Math.round(bmp.width * ratio); c.height = Math.round(bmp.height * ratio);
      const ctx = c.getContext('2d');
      ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, c.width, c.height);
      ctx.drawImage(bmp, 0, 0, c.width, c.height);
      const blob = await new Promise(r => c.toBlob(r, 'image/jpeg', .85));
      return blob && blob.size < file.size ? new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' }) : file;
    } catch { return file; } // se o navegador não conseguir, envia a original e o servidor resolve
  };
  document.querySelectorAll('input[type=file]').forEach(input => input.addEventListener('change', async () => {
    const btn = [...input.form.querySelectorAll('button')].find(b => b.type === 'submit');
    const label = btn?.textContent;
    if (btn) { btn.disabled = true; btn.textContent = 'Preparando fotos...'; }
    const dt = new DataTransfer();
    for (const f of input.files) dt.items.add(await shrink(f));
    input.files = dt.files;
    if (btn) { btn.disabled = false; btn.textContent = label; }
    if (input.id === 'newImages') {
      const box = document.getElementById('newPreview');
      box.innerHTML = '';
      [...input.files].forEach(f => {
        const img = document.createElement('img');
        img.src = URL.createObjectURL(f);
        img.className = 'aspect-square object-cover w-full';
        box.append(img);
      });
    }
  }));
</script>
</body>
</html>
