/*
 * Multi-lingual CodeEditor (Dompdf template fields)
 */

+function ($) { "use strict";

    var Base = $.wn.foundation.base,
        BaseProto = Base.prototype

    var MLCodeEditor = function(element, options) {
        this.options   = options
        this.$el       = $(element)
        this.$value    = $(options.valueElement)
        this.isFocused = false
        this.bindTimer = null
        this.contentDisposable = null

        $.wn.foundation.controlUtils.markDisposable(element)
        Base.call(this)
        this.init()
    }

    MLCodeEditor.prototype = Object.create(BaseProto)
    MLCodeEditor.prototype.constructor = MLCodeEditor

    MLCodeEditor.DEFAULTS = {
        valueElement: null,
        defaultLocale: 'en'
    }

    MLCodeEditor.prototype.init = function() {
        this.$el.multiLingual()

        this.$el.on('setLocale.oc.multilingual', this.proxy(this.onSetLocale))
        this.$el.on('copyLocale.oc.multilingual', this.proxy(this.onCopyLocale))
        this.$el.on('autoTranslateSuccess.oc.multilingual', this.proxy(this.onAutoTranslateSuccess))

        this.$el.one('dispose-control', this.proxy(this.dispose))
        this.bindEditor(0)
    }

    MLCodeEditor.prototype.dispose = function() {
        this.$el.off('setLocale.oc.multilingual', this.proxy(this.onSetLocale))
        this.$el.off('copyLocale.oc.multilingual', this.proxy(this.onCopyLocale))
        this.$el.off('autoTranslateSuccess.oc.multilingual', this.proxy(this.onAutoTranslateSuccess))
        this.$el.off('dispose-control', this.proxy(this.dispose))
        this.$el.removeData('oc.mlCodeEditor')

        if (this.bindTimer) {
            clearTimeout(this.bindTimer)
        }

        if (this.contentDisposable) {
            this.contentDisposable.dispose()
        }

        BaseProto.dispose.call(this)
    }

    MLCodeEditor.prototype.codeEditor = function() {
        return $('[data-control=codeeditor]:first', this.$el).data('oc.codeEditor') || null
    }

    MLCodeEditor.prototype.bindEditor = function(attempt) {
        var editor = this.codeEditor()

        if (editor && editor.model) {
            this.contentDisposable = editor.model.onDidChangeContent(this.proxy(this.onValueChange))
            return
        }

        if (attempt < 40) {
            this.bindTimer = setTimeout(this.proxy(function() {
                this.bindEditor(attempt + 1)
            }), 50)
        }
    }

    MLCodeEditor.prototype.onSetLocale = function(e, locale, localeValue) {
        if (typeof localeValue !== 'string') {
            return
        }

        this.syncEditorValue(localeValue)
    }

    MLCodeEditor.prototype.onCopyLocale = function(e, data) {
        if (typeof data.copyFromValue === 'string') {
            this.syncEditorValue(data.copyFromValue)
        }

        this.$el.multiLingual('autoTranslate', data.copyFromLocale, data.provider)
    }

    MLCodeEditor.prototype.onAutoTranslateSuccess = function(e, data) {
        var self = this

        $.wn.translate.applyAutoTranslateResponse(data, function(value, locale) {
            if (typeof value != 'string') {
                return
            }

            self.$el.multiLingual('setLocaleValue', value, locale)
            self.syncEditorValue(value)
        })
    }

    MLCodeEditor.prototype.onValueChange = function() {
        var editor = this.codeEditor(),
            value = editor && typeof editor.getValue === 'function' ? editor.getValue() : this.$value.val()

        this.$value.val(value)
        this.$el.multiLingual('setLocaleValue', value)
    }

    MLCodeEditor.prototype.syncEditorValue = function(value) {
        var editor = this.codeEditor()

        this.$value.val(value)

        if (editor && typeof editor.setValue === 'function' && editor.model) {
            editor.setValue(value)
        }
    }

    $.fn.mlCodeEditor = function (option) {
        var args = Array.prototype.slice.call(arguments, 1), result

        this.each(function () {
            var $this   = $(this)
            var data    = $this.data('oc.mlCodeEditor')
            var options = $.extend({}, MLCodeEditor.DEFAULTS, $this.data(), typeof option == 'object' && option)
            if (!data) $this.data('oc.mlCodeEditor', (data = new MLCodeEditor(this, options)))
            if (typeof option == 'string') result = data[option].apply(data, args)
            if (typeof result != 'undefined') return false
        })

        return result ? result : this
    }

    $.fn.mlCodeEditor.Constructor = MLCodeEditor

    $(document).render(function (){
        $('[data-control="mlcodeeditor"]').mlCodeEditor()
    })

}(window.jQuery)
