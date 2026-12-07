<script>
function codeEditor() {
    return {
        editor: null,

        init() {
            let rawContent = '';
            try {
                rawContent = JSON.parse(this.$refs.initialData.textContent) ?? '';
            } catch (e) {
                console.error('Error al desempaquetar el contenido inicial:', e);
                rawContent = this.$refs.textarea.value || '';
            }

            this.$refs.textarea.value = rawContent;

            this.editor = CodeMirror.fromTextArea(this.$refs.textarea, {
                lineNumbers: true,
                mode: 'htmlmixed',
                theme: 'default',
                tabSize: 4,
                indentUnit: 4,
                lineWrapping: true,
                viewportMargin: Infinity
            });

            const parentForm = this.$refs.textarea.form;
            if (parentForm) {
                parentForm.addEventListener('submit', () => {
                    this.editor.save();
                });
            }

            this.editor.on('change', (instance) => {
                this.$refs.textarea.value = instance.getValue();
            });
        },

        format() {
            if (!this.editor || typeof html_beautify !== 'function') return;

            const unformattedCode = this.editor.getValue();

            const formattedCode = html_beautify(unformattedCode, {
                indent_size: 4,
                indent_char: ' ',
                max_preserve_newlines: 2,
                preserve_newlines: true,
                unformatted: ['script', 'style', 'code', 'pre', 'span', 'textarea'],
                wrap_line_length: 0
            });

            const cursor = this.editor.getCursor();
            this.editor.setValue(formattedCode);
            this.editor.setCursor(cursor);
        }
    }
}
</script><?php /**PATH C:\laragon\www\nexus-web\resources\views/admin/posts/partials/editor-js.blade.php ENDPATH**/ ?>