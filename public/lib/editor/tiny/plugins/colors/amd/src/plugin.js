import {getTinyMCE} from 'editor_tiny/loader';
import {getPluginMetadata} from 'editor_tiny/utils';
import * as Configuration from './configuration';

const pluginName = 'tiny_colors/plugin';
const component  = 'tiny_colors';

export default new Promise(async (resolve) => {
    const [tinyMCE, pluginMetadata] = await Promise.all([
        getTinyMCE(),
        getPluginMetadata(component, pluginName),
    ]);

    tinyMCE.PluginManager.add(pluginName, () => pluginMetadata);

    resolve([pluginName, Configuration]);
});
