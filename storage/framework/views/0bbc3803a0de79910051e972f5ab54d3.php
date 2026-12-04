<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>"><meta name="theme-color" content="#f5f7f4"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-status-bar-style" content="default"><link rel="manifest" href="<?php echo e(asset('manifest.webmanifest')); ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <title><?php echo $__env->yieldContent('title', 'Dashboard'); ?> · SmartHome</title>
    <link rel="stylesheet" href="<?php echo e(asset('assets/app.css')); ?>?v=2">
    <?php echo $__env->yieldPushContent('head'); ?>
</head>
<body class="app-body">
<div id="scrollProgress" class="scroll-progress" aria-hidden="true"></div>
<div class="app-frame">
    <header class="topbar">
        <a class="brand brand-small" href="<?php echo e(route('dashboard')); ?>"><span class="brand-mark">S</span><span>smarthome<span class="brand-dot">.</span></span></a>
        <div class="topbar-right">
            <a class="icon-button" href="<?php echo e(route('activity')); ?>" aria-label="Aktivitas" title="Aktivitas"><svg viewBox="0 0 24 24"><path d="M4 12h3l2-7 4 14 2-7h5"/></svg></a>
            <a href="<?php echo e(route('profile')); ?>" class="avatar avatar-top"><?php if(auth()->user()->avatar): ?><img src="<?php echo e(asset('storage/'.auth()->user()->avatar)); ?>" alt="Foto profil"><?php else: ?><?php echo e(strtoupper(substr(auth()->user()->name,0,1))); ?><?php endif; ?></a>
        </div>
    </header>
    <main class="app-content">
        <?php if(session('success')): ?><div class="flash flash-success" role="status"><span><?php echo e(session('success')); ?></span></div><?php endif; ?>
        <?php if(session('error')): ?><div class="flash flash-error" role="alert"><span><?php echo e(session('error')); ?></span></div><?php endif; ?>
        <?php if(session('warning')): ?><div class="flash flash-warning" role="status"><span><?php echo e(session('warning')); ?></span></div><?php endif; ?>
        <?php if($errors->any()): ?><div class="flash flash-error"><div><strong>Periksa kembali input.</strong><ul><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($error); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul></div></div><?php endif; ?>
        <?php echo $__env->yieldContent('content'); ?>
    </main>
    <nav class="bottom-nav" aria-label="Navigasi utama">
        <a href="<?php echo e(route('dashboard')); ?>" class="nav-item <?php echo e(request()->routeIs('dashboard') ? 'active' : ''); ?>"><svg viewBox="0 0 24 24"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/></svg><span>Beranda</span></a>
        <a href="<?php echo e(route('devices')); ?>" class="nav-item <?php echo e(request()->routeIs('devices') ? 'active' : ''); ?>"><svg viewBox="0 0 24 24"><rect x="4" y="3" width="16" height="18" rx="3"/><path d="M9 7h6M9 17h6"/></svg><span>Kontrol</span></a>
        <a href="<?php echo e(route('automation')); ?>" class="nav-item <?php echo e(request()->routeIs('automation') ? 'active' : ''); ?>"><svg viewBox="0 0 24 24"><path d="M12 3v3m0 12v3M3 12h3m12 0h3M5.6 5.6l2.1 2.1m8.6 8.6 2.1 2.1m0-12.8-2.1 2.1m-8.6 8.6-2.1 2.1"/><circle cx="12" cy="12" r="4"/></svg><span>Otomasi</span></a>
        <a href="<?php echo e(route('debug')); ?>" class="nav-item <?php echo e(request()->routeIs('debug') ? 'active' : ''); ?>"><svg viewBox="0 0 24 24"><path d="M8 8 4 12l4 4m8-8 4 4-4 4m-2-12-4 16"/></svg><span>Debug</span></a>
        <a href="<?php echo e(route('profile')); ?>" class="nav-item <?php echo e(request()->routeIs('profile') ? 'active' : ''); ?>"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg><span>Profil</span></a>
    </nav>
</div>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.7/dist/gsap.min.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.7/dist/ScrollTrigger.min.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/lenis@1.1.20/dist/lenis.min.js" defer></script>
<script src="<?php echo e(asset('assets/motion.js')); ?>?v=2" defer></script>
<script src="<?php echo e(asset('assets/app.js')); ?>?v=2" defer></script>
<script>if ('serviceWorker' in navigator) window.addEventListener('load',()=>navigator.serviceWorker.register('<?php echo e(asset("sw.js")); ?>').catch(()=>{}));</script>
<?php echo $__env->yieldPushContent('scripts'); ?>
</body></html>
<?php /**PATH C:\laragon\www\smarthome_webapp\resources\views/layouts/app.blade.php ENDPATH**/ ?>