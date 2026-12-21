+function ($) {
    'use strict';

    var registered = false;

    function attachCompleter($form) {
        var $panel = $form.find('[data-control="dynamicpdf-variables"]');
        var $field = $form.find('[data-field-name="content_html"]');
        var wrapper = $field.find('.field-codeeditor').data('oc.codeEditor');

        if (!$panel.length || !wrapper || !wrapper.monaco || registered) {
            return;
        }

        registered = true;
        wrapper.monaco.languages.registerCompletionItemProvider('twig', {
            triggerCharacters: ['.', '|', '{'],
            provideCompletionItems: function () {
                var panel = document.querySelector('[data-control="dynamicpdf-variables"]');
                if (!panel) {
                    return { suggestions: [] };
                }

                var variables = parseJson(panel.dataset.variables);
                var kinds = parseJson(panel.dataset.kinds);
                var suggestions = ['layout', 'sample', 'globals', 'helpers'].reduce(function (all, group) {
                    return all.concat(variables[group] || []);
                }, []).map(function (entry) {
                    return {
                        label: entry.label,
                        kind: wrapper.monaco.languages.CompletionItemKind.Variable,
                        insertText: entry.snippet,
                        detail: kinds.variable || 'variable'
                    };
                });

                return { suggestions: suggestions };
            }
        });
    }

    function parseJson(json) {
        try {
            return JSON.parse(json || '{}');
        } catch (e) {
            return {};
        }
    }

    $(document).on('render ajaxUpdate ajaxAlways', function () {
        $('form').each(function () {
            attachCompleter($(this));
        });
    });
}(window.jQuery);
