@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    function activateWizardStep(wizardId, index) {
        const panes = document.querySelectorAll('.wizard-step-pane[data-wizard-id="' + wizardId + '"]');
        if (!panes.length) return;

        panes.forEach(pane => {
            pane.classList.toggle('d-none', pane.getAttribute('data-step-index') !== String(index));
        });

        const triggers = document.querySelectorAll('.wizard-step-trigger[data-wizard-id="' + wizardId + '"]');
        triggers.forEach(trigger => {
            const isSelected = trigger.getAttribute('data-step-index') === String(index);
            trigger.style.opacity = isSelected ? '1' : '0.78';
            trigger.style.transform = isSelected ? 'translateY(-2px)' : 'none';
            trigger.style.transition = 'all .15s ease';
        });
    }

    document.querySelectorAll('.wizard-step-trigger').forEach(trigger => {
        trigger.addEventListener('click', function () {
            activateWizardStep(this.getAttribute('data-wizard-id'), this.getAttribute('data-step-index'));
        });
    });

    document.querySelectorAll('.wizard-nav-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            activateWizardStep(this.getAttribute('data-wizard-id'), this.getAttribute('data-target-step'));
        });
    });

    document.querySelectorAll('[data-default-step]').forEach(container => {
        activateWizardStep(container.getAttribute('data-wizard-id'), container.getAttribute('data-default-step'));
    });
});
</script>
@endpush
