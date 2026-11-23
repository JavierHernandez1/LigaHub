import {
    ArrowLeft, ArrowRight, ArrowUpRight, Asterisk, CalendarDays, ChevronRight, CircleCheck,
    Flag, Goal, ListFilter, LogOut, MapPin, Medal, Menu, Plus, RefreshCw, Trophy, Users, createIcons,
} from 'lucide';

const renderIcons = () => createIcons({
    icons: {
        ArrowLeft, ArrowRight, ArrowUpRight, Asterisk, CalendarDays, ChevronRight, CircleCheck,
        Flag, Goal, ListFilter, LogOut, MapPin, Medal, Menu, Plus, RefreshCw, Trophy, Users,
    },
});
renderIcons();
document.addEventListener('livewire:init', () => {
    window.Livewire.hook('morphed', () => renderIcons());
});

const toggle = document.querySelector('[data-nav-toggle]');
const nav = document.getElementById(toggle?.getAttribute('aria-controls'));

if (toggle && nav) {
    const setOpen = (open) => {
        nav.dataset.collapsed = String(!open);
        toggle.setAttribute('aria-expanded', String(open));
    };

    setOpen(false);
    toggle.hidden = false;
    toggle.addEventListener('click', () => setOpen(toggle.getAttribute('aria-expanded') !== 'true'));
    nav.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
            setOpen(false);
            toggle.focus();
        }
    });
}

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
if (!reducedMotion.matches && 'IntersectionObserver' in window) {
    const revealObserver = new IntersectionObserver((entries, observer) => {
        for (const entry of entries) {
            if (entry.isIntersecting) {
                entry.target.classList.add('lh-revealed');
                observer.unobserve(entry.target);
            }
        }
    }, { threshold: 0.12 });

    document.querySelectorAll('[data-reveal]').forEach((element) => revealObserver.observe(element));
}
