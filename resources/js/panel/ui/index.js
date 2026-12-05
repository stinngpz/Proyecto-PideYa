import dropdown from './dropdown';

// Menú desplegable del panel (resources/views/components/ui/dropdown-menu)
export default function registerUi(Alpine) {
    Alpine.data('uiDropdown', dropdown);
}
