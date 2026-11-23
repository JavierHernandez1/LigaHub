import {
    ArrowLeft, ArrowRight, ArrowUpRight, CalendarDays, ChevronRight, CircleCheck,
    Goal, ListFilter, LogOut, MapPin, Menu, Plus, RefreshCw, Trophy, Users, createIcons,
} from 'lucide';

const renderIcons = () => createIcons({
    icons: {
        ArrowLeft, ArrowRight, ArrowUpRight, CalendarDays, ChevronRight, CircleCheck,
        Goal, ListFilter, LogOut, MapPin, Menu, Plus, RefreshCw, Trophy, Users,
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
