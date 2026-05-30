<style>
    .page-loader {
        position: fixed;
        inset: 0;
        z-index: 9999;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #f8fafc;
        transition: opacity 0.7s ease, visibility 0.7s ease;
    }

    .page-loader.hide {
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
    }

    .page-loader-inner {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 1.5rem;
    }

    .preloader-logo {
        height: 7rem;
        width: auto;
        animation: pulseSoft 1.8s ease-in-out infinite;
    }

    .preloader-progress {
        position: relative;
        width: 7rem;
        height: 0.375rem;
        border-radius: 9999px;
        overflow: hidden;
        background: #e2e8f0;
    }

    .preloader-progress::before {
        content: '';
        position: absolute;
        inset: 0;
        transform: translateX(-100%);
        background: #16a34a;
        animation: progressSoft 1.5s ease-in-out infinite;
        border-radius: 9999px;
    }

    @keyframes pulseSoft {
        0%,
        100% {
            transform: scale(0.95);
            filter: drop-shadow(0 0 0 rgba(22, 163, 74, 0));
        }

        50% {
            transform: scale(1.05);
            filter: drop-shadow(0 10px 30px rgba(22, 163, 74, 0.2));
        }
    }

    @keyframes progressSoft {
        0% {
            transform: translateX(-100%);
            width: 100%;
        }

        50% {
            transform: translateX(0%);
            width: 40%;
        }

        100% {
            transform: translateX(100%);
            width: 100%;
        }
    }
</style>

<div id="preloader" class="page-loader">
    <div class="page-loader-inner">
        <img src="{{ asset('landing_page/image/logo/logo.png') }}" alt="NexaBot AI" class="preloader-logo" />
        <div class="preloader-progress"></div>
    </div>
</div>

<script>
    (function () {
        const preloader = document.getElementById('preloader');

        function hidePreloader() {
            if (!preloader) {
                return;
            }
            preloader.classList.add('hide');
            setTimeout(function () {
                preloader.remove();
            }, 700);
        }

        if (document.readyState === 'complete') {
            hidePreloader();
        } else {
            window.addEventListener('load', hidePreloader);
        }
    })();
</script>
