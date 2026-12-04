<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>"><meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="manifest" href="<?php echo e(asset('manifest.webmanifest')); ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <title><?php echo $__env->yieldContent('title'); ?> · SmartHome</title>
    <link rel="stylesheet" href="<?php echo e(asset('assets/app.css')); ?>?v=2">
</head>
<body class="auth-body">
    <div class="auth-layout">
        <?php if($errors->any()): ?><div class="auth-errors"><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><div><?php echo e($error); ?></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div><?php endif; ?>
        <?php echo $__env->yieldContent('content'); ?>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.7/dist/gsap.min.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/lenis@1.1.20/dist/lenis.min.js" defer></script>
    <script src="<?php echo e(asset('assets/motion.js')); ?>?v=2" defer></script>
    <script src="<?php echo e(asset('assets/app.js')); ?>?v=2" defer></script>
</body>
</html>
<?php /**PATH C:\laragon\www\smarthome_webapp\resources\views/layouts/guest.blade.php ENDPATH**/ ?>