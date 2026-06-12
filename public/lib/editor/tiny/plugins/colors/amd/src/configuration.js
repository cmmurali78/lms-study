import {addToolbarSection, addToolbarButtons} from 'editor_tiny/utils';

export const configure = (instanceConfig) => {
    let toolbar = instanceConfig.toolbar;
    // Only create the section if it doesn't already exist (defaults.js already includes it).
    if (!toolbar.some(s => s.name === 'colors')) {
        toolbar = addToolbarSection(toolbar, 'colors', 'formatting', true);
        toolbar = addToolbarButtons(toolbar, 'colors', ['forecolor', 'backcolor']);
    }
    return {toolbar};
};
