import {
    ArrowLeft, ArrowRight, ArrowUpRight, CalendarDays, ChevronRight, CircleCheck,
    Goal, ListFilter, LogOut, MapPin, Menu, Plus, Trophy, Users, createIcons,
} from 'lucide';

createIcons({
    icons: {
        ArrowLeft, ArrowRight, ArrowUpRight, CalendarDays, ChevronRight, CircleCheck,
        Goal, ListFilter, LogOut, MapPin, Menu, Plus, Trophy, Users,
    },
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
