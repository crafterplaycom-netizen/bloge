<?php
// Resolve the message and type centrally
$notificationMessage = null;
$notificationIsSuccess = false;

if (isset($flash) && is_array($flash) && !empty($flash['message'])) {
    $notificationMessage = (string) $flash['message'];
    $notificationIsSuccess = (($flash['type'] ?? '') === 'success');
}

// Check for page-specific error variables (which override success flashes because they represent fatal page errors)
if (!empty($errorMessage)) {
    $notificationMessage = (string) $errorMessage;
    $notificationIsSuccess = false;
} elseif (!empty($pageApiError)) {
    $notificationMessage = (string) $pageApiError;
    $notificationIsSuccess = false;
} elseif (!empty($pageError)) {
    $notificationMessage = (string) $pageError;
    $notificationIsSuccess = false;
}

if ($notificationMessage !== null && $notificationMessage !== ''):
?>
<div id="toast-capsule" class="fixed bottom-6 right-6 z-[9999] max-w-sm w-full bg-white/40 dark:bg-slate-800/40 backdrop-blur-xl rounded-full shadow-[0_8px_30px_rgb(0,0,0,0.08)] dark:shadow-none border border-white/60 dark:border-white/10 p-2 pr-4 flex items-center gap-3 transition-[transform,opacity] duration-500 ease-out translate-y-[150%] opacity-0 hover:bg-white/50 dark:hover:bg-slate-800/50">
    <div class="w-10 h-10 rounded-full flex items-center justify-center shrink-0 <?= $notificationIsSuccess ? 'bg-emerald-400/20 text-emerald-600 dark:text-emerald-400' : 'bg-rose-400/20 text-rose-600 dark:text-rose-400' ?>">
        <?= bloge_icon($notificationIsSuccess ? 'check-circle' : 'forbidden-circle', 'w-5 h-5') ?>
    </div>
    <div class="flex-1 min-w-0">
        <p class="text-sm font-bold text-slate-800 dark:text-slate-100 truncate"><?= bloge_escape($notificationMessage) ?></p>
    </div>
    <button type="button" onclick="const t = document.getElementById('toast-capsule'); if(t) { t.classList.remove('translate-y-0', 'opacity-100'); t.classList.add('translate-y-[150%]', 'opacity-0'); }" class="p-1.5 rounded-full hover:bg-slate-100/50 dark:hover:bg-slate-700/50 text-slate-400 dark:text-slate-500 transition-colors shrink-0">
        <?= bloge_icon('close', 'w-4 h-4') ?>
    </button>
</div>
<script>
    setTimeout(() => {
        const t = document.getElementById('toast-capsule');
        if (t) {
            t.classList.remove('translate-y-[150%]', 'opacity-0');
            t.classList.add('translate-y-0', 'opacity-100');
        }
    }, 100);
    setTimeout(() => {
        const t = document.getElementById('toast-capsule');
        if (t) {
            t.classList.remove('translate-y-0', 'opacity-100');
            t.classList.add('translate-y-[150%]', 'opacity-0');
        }
    }, 5000);
</script>
<?php endif; ?>
