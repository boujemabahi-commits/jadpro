@php
    $e = fn ($s) => e((string) $s);
    $name = $tenant->name;
    $wa = preg_replace('/\D/', '', (string) $site['whatsapp']);
    if (str_starts_with($wa, '0')) { $wa = '212'.substr($wa, 1); }
    $heroBadge = $site['hero_badge'] ?: 'التسجيل مفتوح الآن';
    $heroTitle = $site['hero_title'] ?: 'طوّر مهاراتك واصنع مستقبلك مع '.$name;
    $heroText = $site['hero_text'] ?: 'دورات تكوينية بأثمنة مناسبة وتأطير متميز. اختر دورتك وسجّل في دقيقة.';
    $address = $site['address']; $hours = $site['hours']; $map = $site['map_url']; $fb = $site['facebook']; $ig = $site['instagram'];
    $logo = $site['logo_url'];
    $data = []; $badges = [];
    foreach ($courses as $c) {
        $data[] = ['id' => $c->id, 'title' => $c->title, 'packages' => $c->packageList()];
        if ($c->badge && ! in_array($c->badge, $badges, true)) { $badges[] = $c->badge; }
    }
    $titleHtml = $e($heroTitle);
    if (mb_strpos($heroTitle, $name) !== false) { $titleHtml = str_replace($e($name), '<span class="shine">'.$e($name).'</span>', $titleHtml); }
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<title><?= $e($name) ?></title>
<meta name="description" content="<?= $e($heroText) ?>">
<meta property="og:title" content="<?= $e($name) ?>">
<meta property="og:description" content="<?= $e($heroText) ?>">
<?php if ($logo): ?><meta property="og:image" content="<?= $e($logo) ?>"><?php endif; ?>
<meta name="theme-color" content="#004B8D">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800;900&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script>
tailwind.config = { theme: { extend: {
    fontFamily: { sans: ['Tajawal', 'sans-serif'] },
    colors: { jadBlue: '#004B8D', jadNavy: '#002f59', jadRed: '#8B1E3F', jadGold: '#D4AF37' }
} } };
</script>
<style>
html{scroll-behavior:smooth}
body{background:#f6f8fc}
.shine{background:linear-gradient(90deg,#D4AF37,#ffe8a3,#D4AF37);background-size:200% auto;-webkit-background-clip:text;background-clip:text;color:transparent;animation:shine 4s linear infinite}
@keyframes shine{to{background-position:200% center}}
.blob{position:absolute;border-radius:9999px;filter:blur(60px);opacity:.45;animation:float 14s ease-in-out infinite}
@keyframes float{0%,100%{transform:translate(0,0) scale(1)}50%{transform:translate(30px,-25px) scale(1.12)}}
.grid-bg{background-image:linear-gradient(rgba(255,255,255,.06) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.06) 1px,transparent 1px);background-size:42px 42px}
.reveal{opacity:0;transform:translateY(24px);transition:opacity .7s ease,transform .7s ease}
.reveal.in{opacity:1;transform:none}
.card{transition:transform .35s cubic-bezier(.2,.8,.2,1),box-shadow .35s}
.card:hover{transform:translateY(-8px);box-shadow:0 28px 50px -18px rgba(0,75,141,.35)}
.card:hover .card-img{transform:scale(1.07)}
.card-img{transition:transform .8s ease}
.chip.on{background:#004B8D;color:#fff;border-color:#004B8D}
.sheet{transition:transform .35s cubic-bezier(.2,.8,.2,1),opacity .25s}
#reg[hidden]{display:none}
.tchip input:checked+span{background:#004B8D;color:#fff;border-color:#004B8D}
.pk input:checked+span{border-color:#004B8D;background:#eef5ff;box-shadow:0 0 0 2px #004B8D inset}
@media (prefers-reduced-motion:reduce){.blob,.shine{animation:none}.reveal{opacity:1;transform:none}}
</style>
</head>
<body class="text-slate-800 antialiased">

<!-- الشريط العلوي -->
<header id="top" class="fixed inset-x-0 top-0 z-40 transition-all duration-300">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3 flex items-center justify-between gap-3">
        <a href="#" class="flex items-center gap-3">
            <?php if ($logo): ?><img src="<?= $e($logo) ?>" alt="" class="h-12 w-12 rounded-xl object-contain bg-white p-0.5 shadow"><?php else: ?><span class="h-12 w-12 rounded-xl bg-jadGold text-jadNavy grid place-items-center text-2xl font-black shadow"><?= $e(mb_substr($name, 0, 1)) ?></span><?php endif; ?>
            <div class="leading-tight">
                <div class="text-lg sm:text-xl font-extrabold text-white hdr-t"><?= $e($name) ?></div>
                <?php if ($tenant->setting('tagline')): ?><div class="text-[11px] font-bold text-jadGold"><?= $e($tenant->setting('tagline')) ?></div><?php endif; ?>
            </div>
        </a>
        <nav class="hidden md:flex items-center gap-7 text-sm font-bold text-white/90 hdr-n">
            <a href="#courses" class="hover:text-jadGold">الدورات</a>
            <a href="#how" class="hover:text-jadGold">كيف أسجّل؟</a>
            <a href="#contact" class="hover:text-jadGold">تواصل معنا</a>
        </nav>
        <a href="#courses" class="bg-jadGold hover:bg-yellow-400 text-jadNavy font-extrabold py-2.5 px-5 rounded-full text-sm shadow-lg shadow-black/10 transition">سجّل الآن</a>
    </div>
</header>

<!-- الواجهة -->
<section class="relative overflow-hidden bg-gradient-to-br from-jadNavy via-jadBlue to-[#0a3f78] text-white pt-32 pb-24 px-4">
    <div class="absolute inset-0 grid-bg"></div>
    <div class="blob w-80 h-80 bg-jadGold -top-10 -left-16"></div>
    <div class="blob w-96 h-96 bg-jadRed bottom-[-120px] right-[-80px]" style="animation-delay:-5s"></div>
    <div class="relative max-w-5xl mx-auto text-center">
        <span class="reveal inline-flex items-center gap-2 bg-white/10 backdrop-blur border border-white/20 rounded-full px-4 py-1.5 text-sm font-bold mb-6">
            <span class="relative flex h-2.5 w-2.5"><span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-green-400 opacity-75"></span><span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-green-400"></span></span>
            <?= $e($heroBadge) ?>
        </span>
        <h1 class="reveal text-4xl sm:text-6xl font-black leading-tight mb-5"><?= $titleHtml ?></h1>
        <p class="reveal text-blue-100 text-lg sm:text-xl max-w-2xl mx-auto mb-9"><?= $e($heroText) ?></p>
        <div class="reveal flex flex-col sm:flex-row gap-3 justify-center">
            <a href="#courses" class="bg-white text-jadBlue hover:bg-blue-50 font-extrabold py-4 px-8 rounded-2xl shadow-xl transition inline-flex items-center justify-center gap-2"><i class="fa-solid fa-graduation-cap"></i> اكتشف الدورات</a>
            <?php if ($wa): ?><a href="https://wa.me/<?= $e($wa) ?>?text=<?= rawurlencode('السلام عليكم ' . $name . '، أريد معلومات عن الدورات') ?>" target="_blank" rel="noopener" class="bg-[#25D366] hover:bg-[#1ebe5d] font-extrabold py-4 px-8 rounded-2xl shadow-xl transition inline-flex items-center justify-center gap-2"><i class="fa-brands fa-whatsapp text-xl"></i> اسألنا على واتساب</a><?php endif; ?>
        </div>
        <?php if ($courses): ?>
        <div class="reveal mt-12 grid grid-cols-3 max-w-xl mx-auto gap-3">
            <div class="bg-white/10 backdrop-blur rounded-2xl py-4 border border-white/10"><div class="text-3xl font-black text-jadGold"><?= count($courses) ?></div><div class="text-xs text-blue-100 font-bold mt-1">دورة متاحة</div></div>
            <div class="bg-white/10 backdrop-blur rounded-2xl py-4 border border-white/10"><div class="text-3xl font-black text-jadGold"><?= max(1, count($badges)) ?></div><div class="text-xs text-blue-100 font-bold mt-1">مجالات تكوين</div></div>
            <div class="bg-white/10 backdrop-blur rounded-2xl py-4 border border-white/10"><div class="text-3xl font-black text-jadGold"><i class="fa-solid fa-bolt text-2xl"></i></div><div class="text-xs text-blue-100 font-bold mt-1">تسجيل في دقيقة</div></div>
        </div>
        <?php endif; ?>
    </div>
    <svg class="absolute bottom-0 inset-x-0 w-full text-[#f6f8fc]" viewBox="0 0 1440 80" preserveAspectRatio="none" aria-hidden="true"><path fill="currentColor" d="M0,48 C320,96 640,0 960,32 C1180,54 1320,72 1440,56 L1440,80 L0,80 Z"/></svg>
</section>

<!-- الدورات -->
<main id="courses" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 scroll-mt-20">
    <div class="text-center mb-10 reveal">
        <span class="text-jadRed font-extrabold text-sm tracking-widest">برامجنا</span>
        <h2 class="text-3xl sm:text-4xl font-black text-jadBlue mt-2">اختر دورتك وسجّل في دقيقة</h2>
        <p class="text-slate-500 mt-3">اضغط «سجّل الآن» واملأ معلوماتك، وسنتصل بك لتأكيد تسجيلك.</p>
    </div>

    <?php if ($courses): ?>
    <div class="reveal flex flex-col sm:flex-row gap-3 items-stretch sm:items-center justify-between mb-8">
        <div class="flex gap-2 overflow-x-auto pb-1 -mx-1 px-1" id="chips">
            <button type="button" class="chip on shrink-0 border border-slate-200 bg-white rounded-full px-4 py-2 text-sm font-bold text-slate-600 transition" data-f="">الكل</button>
            <?php foreach ($badges as $b): ?>
                <button type="button" class="chip shrink-0 border border-slate-200 bg-white rounded-full px-4 py-2 text-sm font-bold text-slate-600 transition" data-f="<?= $e($b) ?>"><?= $e($b) ?></button>
            <?php endforeach; ?>
        </div>
        <label class="relative sm:w-72">
            <i class="fa-solid fa-magnifying-glass absolute top-1/2 -translate-y-1/2 right-4 text-slate-400"></i>
            <input id="q" type="search" placeholder="ابحث عن دورة…" class="w-full bg-white border border-slate-200 rounded-full py-2.5 pr-11 pl-4 text-sm focus:outline-none focus:ring-2 focus:ring-jadBlue/30">
        </label>
    </div>

    <div id="grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-7">
    <?php foreach ($courses as $c):
        $pk = $c->packageList();
        $img = $c->imageUrl();
        $msg = 'السلام عليكم ' . $name . '، أود الاستفسار عن: ' . $c->title; ?>
        <article class="card reveal bg-white rounded-3xl overflow-hidden border border-slate-100 shadow-sm flex flex-col" data-b="<?= $e($c->badge) ?>" data-t="<?= $e(mb_strtolower($c->title . ' ' . $c->badge . ' ' . $c->description)) ?>">
            <div class="relative h-52 overflow-hidden bg-gradient-to-br from-jadBlue to-jadNavy">
                <?php if ($img): ?><img src="<?= $e($img) ?>" alt="<?= $e($c->title) ?>" loading="lazy" onerror="this.remove()" class="card-img w-full h-full object-cover"><?php else: ?><div class="w-full h-full grid place-items-center text-white/40 text-6xl"><i class="fa-solid fa-book-open"></i></div><?php endif; ?>
                <div class="absolute inset-0 bg-gradient-to-t from-black/55 via-transparent to-transparent"></div>
                <?php if ($c->badge): ?><span class="absolute top-3 right-3 bg-white/90 backdrop-blur text-jadBlue text-xs font-extrabold px-3 py-1 rounded-full shadow"><?= $e($c->badge) ?></span><?php endif; ?>
                <h3 class="absolute bottom-3 right-4 left-4 text-white text-xl font-extrabold drop-shadow"><?= $e($c->title) ?></h3>
            </div>
            <div class="p-6 flex flex-col flex-1">
                <?php if ($c->description): ?><p class="text-slate-600 text-sm leading-relaxed mb-4"><?= nl2br($e($c->description)) ?></p><?php endif; ?>
                <?php if ($c->duration): ?><p class="text-xs font-bold text-jadBlue bg-blue-50 rounded-lg px-3 py-2 mb-4 inline-flex items-center gap-2 self-start"><i class="fa-regular fa-clock"></i> <?= $e($c->duration) ?></p><?php endif; ?>
                <?php if ($pk): ?>
                <ul class="space-y-1.5 mb-5">
                    <?php foreach ($pk as $p): ?>
                    <li class="flex justify-between items-center gap-3 text-sm py-1.5 border-b border-dashed border-slate-100 last:border-0">
                        <span class="text-slate-600 font-medium flex items-center gap-2"><i class="fa-solid fa-circle-check text-jadGold text-xs"></i><?= $e($p['name']) ?></span>
                        <?php if ($p['price'] !== ''): ?><span class="font-extrabold text-jadRed bg-red-50 px-2.5 py-1 rounded-lg whitespace-nowrap"><?= $e($p['price']) ?></span><?php endif; ?>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
                <div class="mt-auto flex gap-2">
                    <button type="button" data-reg="<?= (int) $c->id ?>" class="flex-1 bg-jadBlue hover:bg-jadNavy text-white font-extrabold py-3.5 rounded-2xl transition shadow-md shadow-jadBlue/20 inline-flex items-center justify-center gap-2"><i class="fa-solid fa-pen-to-square"></i> سجّل الآن</button>
                    <?php if ($wa): ?><a href="https://wa.me/<?= $e($wa) ?>?text=<?= rawurlencode($msg) ?>" target="_blank" rel="noopener" aria-label="اسأل على واتساب" title="اسأل على واتساب" class="w-14 bg-[#25D366]/10 hover:bg-[#25D366]/20 text-[#128C7E] rounded-2xl grid place-items-center text-2xl transition"><i class="fa-brands fa-whatsapp"></i></a><?php endif; ?>
                </div>
            </div>
        </article>
    <?php endforeach; ?>
    </div>
    <p id="none" class="hidden text-center text-slate-500 py-10">لا توجد دورة بهذا الاسم.</p>
    <?php else: ?>
        <p class="text-center text-slate-500 py-10">ستُعلن الدورات قريباً. تواصل معنا على واتساب لمعرفة المزيد.</p>
    <?php endif; ?>
</main>

<!-- كيف أسجّل -->
<section id="how" class="bg-white py-16 px-4 scroll-mt-20">
    <div class="max-w-6xl mx-auto">
        <div class="text-center mb-12 reveal">
            <span class="text-jadRed font-extrabold text-sm tracking-widest">سهل وسريع</span>
            <h2 class="text-3xl sm:text-4xl font-black text-jadBlue mt-2">كيف أسجّل؟</h2>
        </div>
        <div class="grid md:grid-cols-3 gap-6">
            <?php foreach ([['fa-hand-pointer', 'اختر دورتك', 'تصفّح الدورات والباقات واختر ما يناسبك.'], ['fa-pen-to-square', 'املأ معلوماتك', 'اسمك ورقم هاتفك ومدينتك وماذا تريد أن تتعلم. أقل من دقيقة.'], ['fa-phone-volume', 'نتصل بك', 'نتواصل معك لتأكيد التسجيل وتحديد موعد البداية.']] as $i => [$ic, $t, $d]): ?>
            <div class="reveal relative bg-slate-50 rounded-3xl p-7 border border-slate-100">
                <div class="absolute -top-4 left-6 w-10 h-10 rounded-full bg-jadGold text-jadNavy font-black grid place-items-center shadow"><?= $i + 1 ?></div>
                <div class="w-14 h-14 rounded-2xl bg-jadBlue text-white grid place-items-center text-2xl mb-4 shadow-lg shadow-jadBlue/20"><i class="fa-solid <?= $ic ?>"></i></div>
                <h3 class="text-xl font-extrabold text-jadBlue mb-2"><?= $t ?></h3>
                <p class="text-slate-600"><?= $d ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- لماذا نحن -->
<section class="py-16 px-4">
    <div class="max-w-6xl mx-auto grid sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <?php foreach ([['fa-chalkboard-user', 'تأطير متميز', 'أساتذة ومكوّنون يرافقونك خطوة بخطوة.'], ['fa-tags', 'أثمنة مناسبة', 'باقات شهرية وطويلة المدة تناسب ميزانيتك.'], ['fa-mobile-screen', 'تسجيل من هاتفك', 'سجّل من أي مكان، دون التنقل إلى المركز.'], ['fa-comments', 'متابعة قريبة', 'نجيب عن أسئلتك على واتساب في أي وقت.']] as [$ic, $t, $d]): ?>
        <div class="reveal bg-white rounded-3xl p-6 border border-slate-100 shadow-sm">
            <i class="fa-solid <?= $ic ?> text-3xl text-jadRed mb-4"></i>
            <h3 class="font-extrabold text-jadBlue text-lg mb-1"><?= $t ?></h3>
            <p class="text-slate-500 text-sm"><?= $d ?></p>
        </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- تواصل -->
<section id="contact" class="px-4 pb-16 scroll-mt-20">
    <div class="reveal max-w-6xl mx-auto relative overflow-hidden rounded-[2rem] bg-gradient-to-l from-jadRed to-[#5c1029] text-white p-8 sm:p-12">
        <div class="blob w-72 h-72 bg-jadGold -bottom-24 -left-10"></div>
        <div class="relative grid md:grid-cols-2 gap-8 items-center">
            <div>
                <h2 class="text-3xl sm:text-4xl font-black mb-3">مستعد تبدأ؟</h2>
                <p class="text-white/80 mb-6">اختر دورتك وسجّل الآن، أو تواصل معنا مباشرة.</p>
                <div class="flex flex-wrap gap-3">
                    <a href="#courses" class="bg-white text-jadRed font-extrabold py-3 px-6 rounded-2xl">سجّل في دورة</a>
                    <?php if ($wa): ?><a href="https://wa.me/<?= $e($wa) ?>" target="_blank" rel="noopener" class="bg-[#25D366] font-extrabold py-3 px-6 rounded-2xl inline-flex items-center gap-2"><i class="fa-brands fa-whatsapp text-xl"></i> واتساب</a><?php endif; ?>
                </div>
            </div>
            <ul class="space-y-3 text-white/90">
                <?php if ($wa): ?><li class="flex items-center gap-3"><i class="fa-solid fa-phone w-6 text-jadGold"></i><a dir="ltr" href="tel:+<?= $e($wa) ?>">+<?= $e($wa) ?></a></li><?php endif; ?>
                <?php if ($address): ?><li class="flex items-center gap-3"><i class="fa-solid fa-location-dot w-6 text-jadGold"></i><?= $map ? '<a href="' . $e($map) . '" target="_blank" rel="noopener" class="underline">' . $e($address) . '</a>' : $e($address) ?></li><?php endif; ?>
                <?php if ($hours): ?><li class="flex items-center gap-3"><i class="fa-regular fa-clock w-6 text-jadGold"></i><?= $e($hours) ?></li><?php endif; ?>
                <?php if ($fb || $ig): ?><li class="flex items-center gap-3 pt-2">
                    <?php if ($fb): ?><a href="<?= $e($fb) ?>" target="_blank" rel="noopener" aria-label="Facebook" class="w-11 h-11 rounded-full bg-white/15 hover:bg-white/25 grid place-items-center text-xl"><i class="fa-brands fa-facebook-f"></i></a><?php endif; ?>
                    <?php if ($ig): ?><a href="<?= $e($ig) ?>" target="_blank" rel="noopener" aria-label="Instagram" class="w-11 h-11 rounded-full bg-white/15 hover:bg-white/25 grid place-items-center text-xl"><i class="fa-brands fa-instagram"></i></a><?php endif; ?>
                </li><?php endif; ?>
            </ul>
        </div>
    </div>
</section>

<footer class="bg-slate-900 text-slate-400 py-8 text-center text-sm">
    <div class="font-extrabold text-white mb-1"><?= $e($name) ?></div>
    <?php if ($tenant->setting('tagline')): ?><div><?= $e($tenant->setting('tagline')) ?></div><?php endif; ?>
    <div class="text-xs text-slate-500 mt-3">© <?= date('Y') ?> <?= $e($name) ?>. جميع الحقوق محفوظة.</div>
</footer>

<?php if ($wa): ?>
<a href="https://wa.me/<?= $e($wa) ?>" target="_blank" rel="noopener" aria-label="واتساب" class="fixed bottom-5 left-5 z-30 w-14 h-14 rounded-full bg-[#25D366] text-white grid place-items-center text-3xl shadow-xl shadow-green-900/30 hover:scale-110 transition"><i class="fa-brands fa-whatsapp"></i></a>
<?php endif; ?>

<!-- نافذة التسجيل -->
<div id="reg" class="fixed inset-0 z-50" hidden role="dialog" aria-modal="true" aria-labelledby="reg-t">
    <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" data-x></div>
    <div class="sheet absolute inset-x-0 bottom-0 sm:inset-auto sm:top-1/2 sm:left-1/2 sm:-translate-x-1/2 sm:-translate-y-1/2 sm:w-[520px] max-h-[92vh] overflow-y-auto bg-white rounded-t-[2rem] sm:rounded-[2rem] shadow-2xl">
        <form id="reg-f" class="p-6 sm:p-8" novalidate>
            <div class="flex items-start justify-between gap-3 mb-5">
                <div>
                    <p class="text-xs font-extrabold text-jadRed tracking-widest">التسجيل في</p>
                    <h3 id="reg-t" class="text-2xl font-black text-jadBlue leading-snug"></h3>
                </div>
                <button type="button" data-x class="w-10 h-10 shrink-0 rounded-full bg-slate-100 hover:bg-slate-200 grid place-items-center" aria-label="إغلاق"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <input type="hidden" name="course_id" id="reg-c">
            <input type="hidden" name="ts" value="<?= $ts ?>"><input type="hidden" name="sig" value="<?= $sig ?>">
            <div class="absolute -left-[9999px]" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

            <div id="reg-pk-w" class="mb-4">
                <p class="text-sm font-bold text-slate-700 mb-2">اختر الباقة</p>
                <div id="reg-pk" class="grid gap-2"></div>
            </div>
            <label class="block mb-4"><span class="text-sm font-bold text-slate-700">الاسم الكامل *</span>
                <input name="full_name" required maxlength="150" autocomplete="name" class="mt-1 w-full border border-slate-200 rounded-xl px-4 py-3 focus:outline-none focus:ring-2 focus:ring-jadBlue/30"></label>
            <div class="grid sm:grid-cols-2 gap-4 mb-4">
                <label class="block"><span class="text-sm font-bold text-slate-700">رقم الهاتف (واتساب) *</span>
                    <input name="phone" required type="tel" inputmode="tel" maxlength="20" dir="ltr" placeholder="06XXXXXXXX" autocomplete="tel" class="mt-1 w-full border border-slate-200 rounded-xl px-4 py-3 text-right focus:outline-none focus:ring-2 focus:ring-jadBlue/30"></label>
                <label class="block"><span class="text-sm font-bold text-slate-700">المدينة *</span>
                    <input name="city" required maxlength="100" autocomplete="address-level2" class="mt-1 w-full border border-slate-200 rounded-xl px-4 py-3 focus:outline-none focus:ring-2 focus:ring-jadBlue/30"></label>
            </div>
            <label class="block mb-4"><span class="text-sm font-bold text-slate-700">ماذا تريد أن تتعلم؟ ما هو هدفك؟</span>
                <textarea name="goal" rows="3" maxlength="1000" placeholder="مثال: أريد تحسين المحادثة للعمل، مستواي مبتدئ…" class="mt-1 w-full border border-slate-200 rounded-xl px-4 py-3 focus:outline-none focus:ring-2 focus:ring-jadBlue/30"></textarea></label>
            <div class="mb-6">
                <p class="text-sm font-bold text-slate-700 mb-2">الوقت المناسب لك</p>
                <div class="flex flex-wrap gap-2">
                    <?php foreach (['morning' => 'صباحاً', 'afternoon' => 'بعد الزوال', 'evening' => 'مساءً', 'weekend' => 'نهاية الأسبوع'] as $k => $v): ?>
                    <label class="tchip cursor-pointer"><input type="radio" name="preferred_time" value="<?= $k ?>" class="sr-only"><span class="inline-block border border-slate-200 rounded-full px-4 py-2 text-sm font-bold text-slate-600 transition"><?= $v ?></span></label>
                    <?php endforeach; ?>
                </div>
            </div>
            <p id="reg-err" class="hidden text-sm font-bold text-red-600 bg-red-50 rounded-xl px-4 py-3 mb-4"></p>
            <button id="reg-go" class="w-full bg-jadBlue hover:bg-jadNavy text-white font-extrabold py-4 rounded-2xl text-lg transition inline-flex items-center justify-center gap-2 disabled:opacity-60"><i class="fa-solid fa-paper-plane"></i> أرسل طلب التسجيل</button>
            <p class="text-xs text-slate-400 text-center mt-3"><i class="fa-solid fa-lock"></i> معلوماتك تبقى عند المركز فقط، ونستعملها للتواصل معك بخصوص التسجيل.</p>
        </form>
        <div id="reg-ok" class="hidden p-8 text-center">
            <div class="w-20 h-20 mx-auto rounded-full bg-green-100 text-green-600 grid place-items-center text-4xl mb-5"><i class="fa-solid fa-check"></i></div>
            <h3 class="text-2xl font-black text-jadBlue mb-2">تم استلام طلبك!</h3>
            <p class="text-slate-600 mb-6">شكراً <b id="reg-n"></b>. سنتصل بك قريباً لتأكيد تسجيلك في <b id="reg-cn"></b>.</p>
            <?php if ($wa): ?><a id="reg-wa" target="_blank" rel="noopener" class="w-full bg-[#25D366] hover:bg-[#1ebe5d] text-white font-extrabold py-4 rounded-2xl inline-flex items-center justify-center gap-2 mb-3"><i class="fa-brands fa-whatsapp text-xl"></i> أكّد على واتساب الآن</a><?php endif; ?>
            <button type="button" data-x class="w-full bg-slate-100 hover:bg-slate-200 font-bold py-3 rounded-2xl">إغلاق</button>
        </div>
    </div>
</div>

<script>
(function () {
    var COURSES = <?= json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var WA = <?= json_encode($wa) ?>;
    var $ = function (s, r) { return (r || document).querySelector(s); };
    var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

    // الشريط العلوي يصبح أبيض عند النزول
    var top = $('#top');
    function hdr() {
        var on = window.scrollY > 40;
        top.classList.toggle('bg-white/90', on); top.classList.toggle('backdrop-blur', on); top.classList.toggle('shadow-sm', on);
        $$('.hdr-t,.hdr-n', top).forEach(function (x) { x.classList.toggle('!text-jadBlue', on); });
    }
    window.addEventListener('scroll', hdr, { passive: true }); hdr();

    // ظهور العناصر عند النزول
    if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (es) { es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } }); }, { threshold: .12 });
        $$('.reveal').forEach(function (x) { io.observe(x); });
    } else $$('.reveal').forEach(function (x) { x.classList.add('in'); });

    // التصفية والبحث
    var f = '', q = '';
    function apply() {
        var n = 0;
        $$('#grid > article').forEach(function (a) {
            var ok = (!f || a.dataset.b === f) && (!q || a.dataset.t.indexOf(q) >= 0);
            a.style.display = ok ? '' : 'none'; if (ok) { n++; a.classList.add('in'); }
        });
        var none = $('#none'); if (none) none.classList.toggle('hidden', n > 0);
    }
    $$('#chips .chip').forEach(function (b) { b.onclick = function () { $$('#chips .chip').forEach(function (x) { x.classList.remove('on'); }); b.classList.add('on'); f = b.dataset.f; apply(); }; });
    var qi = $('#q'); if (qi) qi.addEventListener('input', function () { q = qi.value.trim().toLowerCase(); apply(); });

    // نافذة التسجيل
    var reg = $('#reg'), form = $('#reg-f'), ok = $('#reg-ok'), err = $('#reg-err'), go = $('#reg-go'), cur = null;
    function esc(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
    function open(id) {
        cur = COURSES.filter(function (c) { return c.id === id; })[0]; if (!cur) return;
        $('#reg-t').textContent = cur.title; $('#reg-c').value = cur.id;
        var pk = $('#reg-pk');
        pk.innerHTML = cur.packages.map(function (p, i) {
            return '<label class="pk cursor-pointer"><input type="radio" name="package" class="sr-only" value="' + esc(p.name + (p.price ? ' — ' + p.price : '')) + '"' + (i === 0 ? ' checked' : '') + '>' +
                '<span class="flex justify-between items-center gap-3 border border-slate-200 rounded-xl px-4 py-3 text-sm transition"><b class="text-slate-700">' + esc(p.name) + '</b><span class="font-extrabold text-jadRed">' + esc(p.price) + '</span></span></label>';
        }).join('');
        $('#reg-pk-w').hidden = cur.packages.length < 2;
        form.classList.remove('hidden'); ok.classList.add('hidden'); err.classList.add('hidden');
        reg.hidden = false; document.body.style.overflow = 'hidden';
        setTimeout(function () { var n = form.querySelector('[name=full_name]'); if (n && window.innerWidth > 640) n.focus(); }, 60);
    }
    function shut() { reg.hidden = true; document.body.style.overflow = ''; }
    $$('[data-reg]').forEach(function (b) { b.onclick = function () { open(+b.dataset.reg); }; });
    $$('[data-x]', reg).forEach(function (b) { b.onclick = shut; });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !reg.hidden) shut(); });
    function fail(m) { err.textContent = m; err.classList.remove('hidden'); }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var fd = new FormData(form);
        var name = (fd.get('full_name') || '').trim(), phone = (fd.get('phone') || '').replace(/[^\d+]/g, ''), city = (fd.get('city') || '').trim();
        if (name.length < 2) return fail('اكتب اسمك الكامل.');
        if (phone.replace(/\D/g, '').length < 9) return fail('اكتب رقم هاتف صحيح، مثال: 0612345678');
        if (city.length < 2) return fail('اكتب مدينتك.');
        err.classList.add('hidden'); go.disabled = true;
        fetch(<?= json_encode($registerUrl) ?>, { method: 'POST', body: fd, credentials: 'omit' })
            .then(function (r) { return r.json(); })
            .then(function (j) {
                go.disabled = false;
                if (!j.ok) return fail(j.error || 'لم يُرسل الطلب، حاول مجدداً.');
                $('#reg-n').textContent = name; $('#reg-cn').textContent = cur.title;
                var w = $('#reg-wa');
                if (w) w.href = 'https://wa.me/' + WA + '?text=' + encodeURIComponent(<?= json_encode('السلام عليكم ' . $name . '، سجّلت للتو في: ', JSON_UNESCAPED_UNICODE) ?> + cur.title + (fd.get('package') ? ' (' + fd.get('package') + ')' : '') + '\nالاسم: ' + name + '\nالمدينة: ' + city);
                form.reset(); form.classList.add('hidden'); ok.classList.remove('hidden');
            })
            .catch(function () { go.disabled = false; fail('مشكلة في الاتصال، حاول مجدداً.'); });
    });
})();
</script>
</body>
</html>
