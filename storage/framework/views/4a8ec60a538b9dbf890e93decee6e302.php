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

            window.editor = this.editor;
            this.$refs.textarea._cmInstance = this.editor;

            const parentForm = this.$refs.textarea.form;
            if (parentForm) {
                parentForm.addEventListener('submit', () => {
                    this.editor.save();
                });
            }

            this.editor.on('change', (instance) => {
                this.$refs.textarea.value = instance.getValue();
                this.$refs.textarea.dispatchEvent(new Event('input', { bubbles: true }));
            });

            // Eventos para insertar o reemplazar contenido desde el Generador de Prompts de Blog
            window.addEventListener('blog-content-set', (e) => {
                const html = (e.detail && typeof e.detail.html === 'string') ? e.detail.html : '';
                this.setContent(html);
            });

            window.addEventListener('blog-content-insert', (e) => {
                const d = e.detail || {};
                if (typeof d.html !== 'string' || !d.html.trim()) return;
                this.insertContent(d.html, d.mode || 'append');
            });
        },

        setContent(html) {
            if (!this.editor) return;
            this.editor.setValue(html || '');
            this.editor.refresh();
            this.editor.focus();
            this.$refs.textarea.value = this.editor.getValue();
            this.$refs.textarea.dispatchEvent(new Event('input', { bubbles: true }));
        },

        insertContent(html, mode = 'append') {
            if (!this.editor) return;
            const current = this.editor.getValue() || '';
            const clean = html.trim();

            if (mode === 'replace') {
                this.setContent(clean);
                return;
            }
            if (mode === 'cursor') {
                this.editor.replaceSelection('\n' + clean + '\n');
            } else if (mode === 'prepend') {
                this.editor.setValue(clean + (current.trim() ? '\n\n' + current : ''));
            } else {
                this.editor.setValue((current.trim() ? current.trimEnd() + '\n\n' : '') + clean);
            }

            this.editor.refresh();
            this.editor.focus();
            this.$refs.textarea.value = this.editor.getValue();
            this.$refs.textarea.dispatchEvent(new Event('input', { bubbles: true }));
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
    };
}
</script><?php /**PATH C:\laragon\www\nexus-web\resources\views/admin/posts/partials/editor-js.blade.php ENDPATH**/ ?>