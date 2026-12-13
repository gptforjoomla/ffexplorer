export const explorerData = Joomla.getOptions('com_ffexplorer');

export const arrange = function(items) {
    items.sort((a, b) => {
        if (a.type !== b.type) {
            return a.type === 'folder' ? -1 : 1;
        }

        const min = Math.min(a.name.length, b.name.length);

        for (let i = 0; i < min; i++) { 
            const aSub = a.name.toLowerCase().substring(i, 1);
            const bSub = b.name.toLowerCase().substring(i, 1);

            if (aSub !== bSub) {
                return aSub < bSub ? -1 : 1;
            }
        }

        return a.name.length < b.name.length ? - 1 : 1;
    });

    return items;
}

export function translate(key, value) {
    const text = Joomla.Text._('COM_FFEXPLORER_UI_' + key);
    if (value === undefined) {
        return text;
    }

    const isolatedValue = explorerData.locale === 'fa-IR' ? '\u2068' + value + '\u2069' : value;
    return text.replace('%s', () => isolatedValue);
}
