document.addEventListener('DOMContentLoaded', function() {
    const savedTheme = localStorage.getItem('colorTheme') || 'default';
    document.body.className = `theme-${savedTheme}`;
});
