<?php
    $aiEnabled = (\App\Models\Setting::where('key', 'ai_enabled')->value('value') ?? '0') === '1';
    $aiModels = class_exists(\App\Services\GeminiService::class)
        ? \App\Services\GeminiService::availableModels()
        : [];
    $defaultModel = \App\Models\Setting::where('key', 'ai_default_model')->value('value') ?? 'gemini-2.5-flash';
?>

<?php if(! $aiEnabled): ?>
    <!-- =========================================================================
         MODO CLÁSICO (IA APAGADA): CODEMIRROR + SECCIONES, DUPLICAR, DESHACER Y PROMPTS
         ========================================================================= -->
    <div x-data="classicModuleAssistant()"
         @module-html-replaced.window="replaceSection($event.detail)"
         class="space-y-3">

        <div class="flex flex-wrap justify-between items-center gap-2">
            <div class="inline-flex bg-gray-100 p-1 rounded-xl border border-gray-200">
                <button type="button" @click="mode = 'code'"
                        :class="mode === 'code' ? 'bg-white text-brandDark shadow-sm' : 'text-gray-500 hover:text-gray-800'"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5">
                    <i class="fa-solid fa-code"></i> Código HTML (CodeMirror)
                </button>
                <button type="button" @click="openSectionsView()"
                        :class="mode === 'sections' ? 'bg-white text-brandDark shadow-sm' : 'text-gray-500 hover:text-gray-800'"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5">
                    <i class="fa-solid fa-layer-group"></i> Secciones / Prompt de Ajuste
                </button>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button" @click="$dispatch('open-prompt-builder', { pageType: 'single_module' })"
                        class="inline-flex items-center gap-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-800 text-xs font-bold py-1.5 px-3 rounded-lg transition shadow-sm border border-indigo-200"
                        title="Generar prompt para crear un módulo nuevo">
                    <i class="fa-solid fa-plus-circle text-indigo-600"></i> Prompt Módulo Nuevo
                </button>
                <button type="button" @click="previewAllClassic()"
                        class="inline-flex items-center gap-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-xs font-bold py-1.5 px-3 rounded-lg transition shadow-sm border border-emerald-200">
                    <i class="fa-solid fa-eye text-emerald-600"></i> Vista Previa
                </button>

                <button type="button" @click="$dispatch('open-module-prompt', { html: '' })"
                        class="inline-flex items-center gap-1.5 bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs font-bold py-1.5 px-3 rounded-lg transition shadow-sm border border-amber-200">
                    <i class="fa-solid fa-wand-magic-sparkles text-amber-600"></i> Ajustar fragmento suelto
                </button>
                <button type="button" x-show="mode === 'code'" @click="$dispatch('format-code-page')"
                        class="inline-flex items-center gap-1.5 bg-purple-50 hover:bg-purple-100 text-purple-700 text-xs font-bold py-1.5 px-3 rounded-lg transition shadow-sm border border-purple-200">
                    <i class="fa-solid fa-indent"></i> Ordenar Código
                </button>
            </div>
        </div>

        <div x-show="toastMsg" style="display: none;"
             class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center gap-2">
            <i class="fa-solid fa-circle-check"></i>
            <span x-text="toastMsg"></span>
        </div>

        <!-- Vista A: CodeMirror Clásico -->
        <div x-show="mode === 'code'"
             x-data="codeEditor()"
             @format-code-page.window="format()"
             class="border border-gray-200 rounded-xl overflow-hidden shadow-sm">
            <textarea x-ref="textarea" name="content" id="content" class="hidden"></textarea>
            <script type="application/json" x-ref="initialData">
                <?php echo json_encode($initialContent ?? ''); ?>

            </script>
        </div>

        <!-- Vista B: Secciones detectadas automáticamente (0 IA interna) -->
        <div x-show="mode === 'sections'" style="display: none;"
             class="bg-gray-50 border border-gray-200 rounded-2xl p-4 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-xs text-gray-600">
                    Cada etiqueta <code class="font-mono text-brandDark font-semibold"><section></code> detectada aparece aquí para duplicarla, ajustar con prompt externo o deshacer cambios.
                </p>
                <div class="flex items-center gap-3 shrink-0">
                    <button type="button" x-show="globalHistory.length > 0" @click="undoLastGlobal()"
                            class="text-xs font-bold text-slate-700 hover:text-brandDark transition">
                        <i class="fa-solid fa-rotate-left mr-1"></i> Deshacer (<span x-text="globalHistory.length"></span>)
                    </button>
                    <button type="button" @click="refreshSections()"
                            class="text-xs font-bold text-brandDark hover:text-brandLight transition">
                        <i class="fa-solid fa-rotate mr-1"></i> Volver a leer HTML
                    </button>
                </div>
            </div>

            <div x-show="sections.length === 0"
                 class="text-center py-8 px-4 text-xs text-gray-500 bg-white rounded-xl border border-dashed border-gray-300">
                No se detectaron bloques <code class="font-mono"><section>...</section></code> todavía. Pega tu código en CodeMirror o usa <strong>Ajustar fragmento suelto</strong>.
            </div>

            <div class="space-y-2" x-show="sections.length > 0">
                <template x-for="(sec, idx) in sections" :key="sec.start + '_' + idx">
                    <div class="bg-white border border-gray-200 rounded-xl p-3.5 flex flex-wrap items-center justify-between gap-3 hover:border-brandLight transition shadow-sm">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-7 h-7 rounded-lg bg-brandDark text-white text-xs font-black flex items-center justify-center shrink-0"
                                  x-text="idx + 1"></span>
                            <div class="min-w-0">
                                <strong class="block text-sm text-gray-900 truncate" x-text="sec.title"></strong>
                                <span class="text-[11px] text-gray-500"
                                      x-text="sec.imgCount + ' imágenes · ' + sec.videoCount + ' videos · ' + sec.html.length.toLocaleString('es-MX') + ' caracteres'"></span>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <button type="button" @click="duplicateSection(idx)"
                                    class="px-2.5 py-1.5 rounded-lg bg-sky-50 hover:bg-sky-100 text-sky-800 border border-sky-200 text-xs font-bold transition flex items-center gap-1"
                                    title="Duplicar esta sección debajo para comparar dos versiones">
                                <i class="fa-regular fa-clone"></i> Duplicar
                            </button>
                            <button type="button" @click="previewClassicSection(idx)"
                                    class="px-2.5 py-1.5 rounded-lg bg-teal-50 hover:bg-teal-100 text-teal-800 border border-teal-200 text-xs font-bold transition flex items-center gap-1"
                                    title="Renderizar solo esta sección">
                                <i class="fa-solid fa-eye"></i> Ver
                            </button>
                            <button type="button"
                                    @click="$dispatch('open-module-prompt', { sourceKey: 'classic', index: idx, title: sec.title, html: sec.html })"
                                    class="px-3 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs font-bold transition flex items-center gap-1.5">
                                <i class="fa-solid fa-file-pen"></i> Prompt de Ajuste
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <?php if (! $__env->hasRenderedOnce('b2c37d8e-65d7-478a-b15d-d8ae422fd1e8')): $__env->markAsRenderedOnce('b2c37d8e-65d7-478a-b15d-d8ae422fd1e8'); ?>
    
    <script>
    function classicModuleAssistant() {
        return {
            mode: 'code',
            sections: [],
            globalHistory: [],
            toastMsg: '',

            getEditorEl() {
                const ta = document.getElementById('content') || document.querySelector('textarea[name="content"]');
                if (!ta) return { ta: null, cm: null };
                const cmWrapper = ta.parentElement ? ta.parentElement.querySelector('.CodeMirror') : null;
                const cm = cmWrapper && cmWrapper.CodeMirror ? cmWrapper.CodeMirror : null;
                return { ta, cm };
            },

            previewClassicSection(idx) {
              const list = this.sections.map((s, i) => ({
                  title: s.title || `Sección #${i + 1}`,
                  html: s.html || ''
              }));
              window.dispatchEvent(new CustomEvent('open-module-preview', {
                  detail: { scope: 'single', index: idx, items: list }
              }));
          },

          previewAllClassic() {
              const raw = this.readFullHtml();
              const parsed = this.parseSections(raw);
              const list = parsed.map((s, i) => ({
                  title: s.title || `Sección #${i + 1}`,
                  html: s.html || ''
              }));
              window.dispatchEvent(new CustomEvent('open-module-preview', {
                  detail: { scope: 'all', index: 0, items: list, rawHtml: raw }
              }));
          },

            readFullHtml() {
                const { ta, cm } = this.getEditorEl();
                if (cm && typeof cm.getValue === 'function') return cm.getValue();
                return ta ? ta.value : '';
            },

            writeFullHtml(html) {
                const { ta, cm } = this.getEditorEl();
                if (cm && typeof cm.setValue === 'function') cm.setValue(html);
                if (ta) {
                    ta.value = html;
                    ta.dispatchEvent(new Event('input', { bubbles: true }));
                }
            },

            flashToast(msg) {
                this.toastMsg = msg;
                setTimeout(() => { this.toastMsg = ''; }, 5000);
            },

            pushHistory(html, label) {
                this.globalHistory.unshift({ html, label });
                if (this.globalHistory.length > 10) this.globalHistory.pop();
            },

            undoLastGlobal() {
                if (this.globalHistory.length === 0) return;
                const prev = this.globalHistory.shift();
                this.writeFullHtml(prev.html);
                this.refreshSections();
                this.flashToast(`Se restauró el estado anterior (${prev.label}).`);
            },

            openSectionsView() {
                this.refreshSections();
                this.mode = 'sections';
            },

            refreshSections() {
                this.sections = this.parseSections(this.readFullHtml());
            },

            parseSections(html) {
                if (!html) return [];
                const results = [];
                const tokenRx = /<!--[\s\S]*?-->|<section\b[^>]*>|<\/section\s*>/gi;
                let depth = 0;
                let start = -1;
                let startComment = null;
                let m;

                while ((m = tokenRx.exec(html)) !== null) {
                    const tok = m[0];
                    if (tok.startsWith('<!--')) {
                        if (depth === 0 && /^<!--\s*\[MODULO:/i.test(tok)) {
                            startComment = { pos: m.index, text: tok };
                        } else if (depth === 0 && /^<!--\s*\[\/MODULO\]/i.test(tok) && results.length > 0) {
                            const last = results[results.length - 1];
                            last.end = m.index + tok.length;
                            last.html = html.slice(last.start, last.end);
                        }
                        continue;
                    }
                    if (/^<section\b/i.test(tok)) {
                        if (depth === 0) start = startComment ? startComment.pos : m.index;
                        depth++;
                    } else if (/^<\/section/i.test(tok) && depth > 0) {
                        depth--;
                        if (depth === 0 && start !== -1) {
                            const end = m.index + tok.length;
                            const frag = html.slice(start, end);
                            results.push(this.describeSection(frag, start, end, results.length));
                            start = -1;
                            startComment = null;
                        }
                    }
                }
                return results;
            },

            describeSection(frag, start, end, idx) {
                let title = '';
                const jsonMod = frag.match(/<!--\s*\[MODULO:\s*(\{.*?\})\s*\]\s*-->/i);
                if (jsonMod) {
                    try {
                        const meta = JSON.parse(jsonMod[1]);
                        if (meta.title) title = String(meta.title).trim();
                    } catch (e) {}
                }
                if (!title) {
                    const pipeMod = frag.match(/<!--\s*\[MODULO:\s*[^|\]]*\|\s*([^\]]+)\]/i);
                    if (pipeMod) title = pipeMod[1].trim();
                }

                const doc = new DOMParser().parseFromString(frag, 'text/html');
                if (!title) {
                    const heading = doc.querySelector('h1, h2, h3');
                    if (heading && heading.textContent.trim()) {
                        title = heading.textContent.replace(/\s+/g, ' ').trim().slice(0, 50);
                    } else {
                        const secId = doc.querySelector('section')?.getAttribute('id');
                        title = secId ? ('#' + secId) : ('Sección #' + (idx + 1));
                    }
                }
                return {
                    start,
                    end,
                    title,
                    html: frag,
                    imgCount: doc.querySelectorAll('img').length,
                    videoCount: doc.querySelectorAll('iframe, video').length
                };
            },

            duplicateSection(idx) {
                const currentHtml = this.readFullHtml();
                const freshSections = this.parseSections(currentHtml);
                const target = freshSections[idx];
                if (!target) return;

                this.pushHistory(currentHtml, `antes de duplicar #${idx + 1}`);
                const updated = currentHtml.slice(0, target.end) + '\n\n' + target.html + currentHtml.slice(target.end);
                this.writeFullHtml(updated);
                this.refreshSections();
                this.flashToast(`Sección #${idx + 1} duplicada en #${idx + 2} para comparar diseños.`);
            },

            replaceSection(detail) {
                if (!detail || detail.sourceKey !== 'classic' || typeof detail.index !== 'number') return;
                const currentHtml = this.readFullHtml();
                const freshSections = this.parseSections(currentHtml);
                const target = freshSections[detail.index];
                if (!target) return;

                this.pushHistory(currentHtml, `antes de ajustar #${detail.index + 1}`);
                const updated = currentHtml.slice(0, target.start) + detail.html + currentHtml.slice(target.end);
                this.writeFullHtml(updated);
                this.sections = this.parseSections(updated);
                this.flashToast(`Sección #${detail.index + 1} actualizada (puedes usar Deshacer si prefieres volver). Recuerda guardar la página.`);
            }
        };
    }
    </script>
    
    <?php endif; ?>
<?php else: ?>
    <!-- =========================================================================
         MODO MODULAR CON IA + AJUSTE REFORZADO + HISTORIAL + DUPLICADOR + PROMPTS
         ========================================================================= -->
    <div x-data="modularPageBuilder('<?php echo e($defaultModel); ?>')"
         @ai-full-page-generated.window="loadFullHtmlFromEvent($event.detail.html)"
         @module-html-replaced.window="applyExternalModuleHtml($event.detail)"
         @format-code-page.window="formatRawEditor()"
         class="space-y-4">

        <script type="application/json" x-ref="initialPageContent">
            <?php echo json_encode($initialContent ?? ''); ?>

        </script>

        <!-- BARRA SUPERIOR DE CONTROL -->
        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3 bg-slate-900 text-white p-4 rounded-2xl shadow-md">
            <div class="flex flex-wrap items-center gap-2 bg-slate-800 p-1 rounded-xl w-fit">
                <button type="button"
                        @click="switchMode('modular')"
                        :class="viewMode === 'modular' ? 'bg-indigo-600 text-white shadow' : 'text-gray-300 hover:text-white'"
                        class="px-3.5 py-2 rounded-lg text-xs font-bold transition flex items-center gap-1.5">
                    <i class="fa-solid fa-cubes"></i> Constructor por Módulos
                    <span class="px-1.5 py-0.5 text-[10px] rounded-full bg-black/30" x-text="modules.length"></span>
                </button>
                <button type="button"
                        @click="switchMode('raw')"
                        :class="viewMode === 'raw' ? 'bg-indigo-600 text-white shadow' : 'text-gray-300 hover:text-white'"
                        class="px-3.5 py-2 rounded-lg text-xs font-bold transition flex items-center gap-1.5">
                    <i class="fa-solid fa-code"></i> Código HTML Completo
                </button>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <template x-if="viewMode === 'raw'">
                    <div class="flex items-center gap-2">
                        <button type="button" @click="openMediaPicker('raw_insert')"
                                class="bg-slate-800 hover:bg-slate-700 text-gray-200 text-xs font-bold py-2 px-3 rounded-xl border border-slate-700 transition flex items-center gap-1.5">
                            <i class="fa-solid fa-images text-indigo-400"></i> Biblioteca
                        </button>
                        <button type="button" @click="formatRawEditor()"
                                class="bg-slate-800 hover:bg-slate-700 text-gray-200 text-xs font-bold py-2 px-3 rounded-xl border border-slate-700 transition flex items-center gap-1.5">
                            <i class="fa-solid fa-indent text-purple-400"></i> Ordenar HTML
                        </button>
                    </div>
                </template>

                <button type="button" @click="$dispatch('open-prompt-builder', { pageType: 'single_module' })"
                        class="bg-indigo-500/20 hover:bg-indigo-500/30 text-indigo-100 border border-indigo-400/40 text-xs font-bold py-2 px-3 rounded-xl transition flex items-center gap-1.5"
                        title="Abrir el generador de prompt adaptado para crear un módulo nuevo">
                    <i class="fa-solid fa-terminal text-indigo-300"></i> Prompt Módulo
                </button>

                <button type="button" @click="previewAllModules()"
                        :disabled="modules.length === 0"
                        class="bg-emerald-500/20 hover:bg-emerald-500/30 disabled:opacity-40 text-emerald-100 border border-emerald-400/40 text-xs font-bold py-2 px-3 rounded-xl transition flex items-center gap-1.5"
                        title="Renderizar todos los módulos en orden">
                    <i class="fa-solid fa-eye text-emerald-300"></i> Vista Previa
                </button>

                <button type="button" @click="$dispatch('open-module-prompt', { html: '' })"
                        class="bg-amber-500/15 hover:bg-amber-500/25 text-amber-200 border border-amber-400/30 text-xs font-bold py-2 px-3 rounded-xl transition flex items-center gap-1.5"
                        title="Generar prompt de ajuste pegando cualquier fragmento HTML suelto">
                    <i class="fa-solid fa-file-pen"></i> Ajustar suelto
                </button>

                <button type="button" @click="openFreeModal()"
                        class="bg-slate-800 hover:bg-slate-700 text-indigo-200 border border-indigo-400/30 text-xs font-bold py-2 px-3.5 rounded-xl transition flex items-center gap-1.5">
                    <i class="fa-solid fa-sparkles text-indigo-300"></i> + Módulo Libre
                </button>

                <button type="button" @click="openAddModal(null)"
                        class="bg-gradient-to-r from-indigo-500 to-purple-600 hover:from-indigo-600 hover:to-purple-700 text-white text-xs font-black py-2 px-4 rounded-xl shadow-lg transition flex items-center gap-2">
                    <i class="fa-solid fa-plus-circle"></i> + Agregar Módulo Guiado
                </button>
            </div>
        </div>

        <!-- Notificación temporal -->
        <div x-show="toastMsg" style="display: none;"
             class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center gap-2">
            <i class="fa-solid fa-circle-check"></i>
            <span x-text="toastMsg"></span>
        </div>

        <!-- =====================================================================
             VISTA 1: LISTA DE MÓDULOS
             ===================================================================== -->
        <div x-show="viewMode === 'modular'" class="space-y-3">

            <!-- Estado vacío -->
            <template x-if="modules.length === 0">
                <div class="border-2 border-dashed border-indigo-200 bg-indigo-50/40 rounded-3xl p-10 text-center space-y-4">
                    <div class="w-14 h-14 rounded-2xl bg-indigo-100 text-indigo-600 flex items-center justify-center mx-auto text-2xl shadow-sm">
                        <i class="fa-solid fa-layer-group"></i>
                    </div>
                    <div class="max-w-md mx-auto">
                        <h4 class="text-base font-black text-gray-900">Tu página aún no tiene módulos</h4>
                        <p class="text-xs text-gray-500 mt-1">
                            Agrega tu primer bloque con IA, genera un <strong>Prompt Módulo</strong> para IA externa o pega código en <em>Código HTML Completo</em>.
                        </p>
                    </div>
                    <div class="flex flex-wrap justify-center gap-3 pt-2">
                        <button type="button" @click="openAddModal(null)"
                                class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-md transition flex items-center gap-2">
                            <i class="fa-solid fa-wand-magic-sparkles"></i> Agregar Primer Módulo Guiado
                        </button>
                        <button type="button" @click="$dispatch('open-prompt-builder', { pageType: 'single_module' })"
                                class="px-4 py-2.5 bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200 text-xs font-bold rounded-xl transition flex items-center gap-2">
                            <i class="fa-solid fa-terminal"></i> Prompt Módulo Nuevo
                        </button>
                        <button type="button" @click="openFreeModal()"
                                class="px-4 py-2.5 bg-purple-600 hover:bg-purple-700 text-white text-xs font-bold rounded-xl shadow transition flex items-center gap-2">
                            <i class="fa-solid fa-sparkles"></i> Módulo Libre
                        </button>
                        <button type="button" @click="addEmptyManualBlock()"
                                class="px-4 py-2.5 bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 text-xs font-bold rounded-xl transition flex items-center gap-2">
                            <i class="fa-solid fa-code"></i> Bloque HTML Manual
                        </button>
                    </div>
                </div>
            </template>

            <!-- Tarjetas de Módulos -->
            <template x-for="(mod, idx) in modules" :key="mod.id">
                <div class="bg-white rounded-2xl border border-gray-200 shadow-sm hover:border-indigo-300 transition overflow-hidden">
                    <div class="px-4 sm:px-5 py-3.5 bg-gray-50/80 border-b border-gray-100 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-7 h-7 rounded-lg bg-indigo-600 text-white text-xs font-black flex items-center justify-center shadow-sm shrink-0"
                                  x-text="idx + 1"></span>
                            <div class="flex flex-wrap items-center gap-2 min-w-0">
                                <input type="text" x-model="mod.title" @input="syncModulesToRaw()"
                                       class="text-sm font-black text-gray-900 bg-transparent border-0 border-b border-transparent hover:border-gray-300 focus:border-indigo-500 focus:ring-0 p-0 max-w-[220px] sm:max-w-xs">
                                <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-md bg-indigo-100 text-indigo-800"
                                      x-text="getVariantLabel(mod.variant)"></span>
                                <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-md"
                                      :class="mod.bg === 'dark' ? 'bg-slate-800 text-white' : 'bg-amber-100 text-amber-800'"
                                      x-text="mod.bg === 'dark' ? 'Fondo Oscuro' : 'Fondo Claro'"></span>
                            </div>
                        </div>

                        <!-- Acciones del bloque -->
                        <div class="flex flex-wrap items-center gap-1.5">
                            <button type="button" @click="moveModule(idx, -1)" :disabled="idx === 0"
                                    title="Subir módulo"
                                    class="p-2 rounded-lg text-xs font-bold text-gray-600 hover:bg-gray-200 disabled:opacity-30 transition">
                                <i class="fa-solid fa-arrow-up"></i>
                            </button>
                            <button type="button" @click="moveModule(idx, 1)" :disabled="idx === modules.length - 1"
                                    title="Bajar módulo"
                                    class="p-2 rounded-lg text-xs font-bold text-gray-600 hover:bg-gray-200 disabled:opacity-30 transition">
                                <i class="fa-solid fa-arrow-down"></i>
                            </button>

                            <button type="button" @click="duplicateModule(idx)"
                                    title="Duplicar módulo debajo para comparar dos diseños"
                                    class="px-2.5 py-1.5 rounded-lg text-xs font-bold border bg-sky-50 hover:bg-sky-100 text-sky-800 border-sky-200 transition flex items-center gap-1">
                                <i class="fa-regular fa-clone"></i> Duplicar
                            </button>

                            <button type="button" @click="previewSingleModule(idx)"
                                    title="Renderizar solo este bloque"
                                    class="px-2.5 py-1.5 rounded-lg text-xs font-bold border bg-teal-50 hover:bg-teal-100 text-teal-800 border-teal-200 transition flex items-center gap-1">
                                <i class="fa-solid fa-eye"></i> Ver
                            </button>

                            <button type="button" x-show="(mod.history || []).length > 0"
                                    @click="mod.showHistory = !mod.showHistory"
                                    class="px-2.5 py-1.5 rounded-lg text-xs font-bold border transition flex items-center gap-1"
                                    :class="mod.showHistory ? 'bg-slate-800 text-white border-slate-800' : 'bg-slate-100 hover:bg-slate-200 text-slate-800 border-slate-300'"
                                    title="Ver y restaurar versiones anteriores de este módulo">
                                <i class="fa-solid fa-clock-rotate-left"></i>
                                <span>Historial (<span x-text="(mod.history || []).length"></span>)</span>
                            </button>

                            <button type="button" @click="toggleVisualInspector(idx)"
                                    class="px-2.5 py-1.5 rounded-lg text-xs font-bold border transition flex items-center gap-1"
                                    :class="mod.showVisuals ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-emerald-50 text-emerald-800 border-emerald-200 hover:bg-emerald-100'"
                                    title="Cambiar íconos o imágenes sin gastar tokens">
                                <i class="fa-solid fa-icons"></i> Íconos / Fotos
                            </button>

                            <button type="button"
                                    @click="$dispatch('open-module-prompt', { sourceKey: 'modular', index: idx, title: mod.title, html: mod.html })"
                                    class="px-2.5 py-1.5 rounded-lg text-xs font-bold border bg-amber-50 hover:bg-amber-100 text-amber-800 border-amber-200 transition flex items-center gap-1"
                                    title="Generar prompt de ajuste para usar en una IA externa (sin gastar saldo interno)">
                                <i class="fa-solid fa-file-pen"></i> Prompt de Ajuste
                            </button>

                            <button type="button" @click="toggleRefinePanel(idx)"
                                    class="px-2.5 py-1.5 rounded-lg text-xs font-bold border transition flex items-center gap-1"
                                    :class="mod.showRefine ? 'bg-purple-600 text-white border-purple-600' : 'bg-purple-50 text-purple-800 border-purple-200 hover:bg-purple-100'">
                                <i class="fa-solid fa-wand-magic-sparkles"></i> Ajustar con IA
                            </button>

                            <button type="button" @click="mod.showCode = !mod.showCode"
                                    class="px-2.5 py-1.5 rounded-lg text-xs font-bold border transition flex items-center gap-1"
                                    :class="mod.showCode ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-gray-700 border-gray-200 hover:bg-gray-100'">
                                <i class="fa-solid fa-code"></i> HTML
                            </button>

                            <button type="button" @click="openAddModal(idx)"
                                    title="Reemplazar por otro diseño desde cero"
                                    class="px-2.5 py-1.5 rounded-lg text-xs font-bold bg-gray-100 hover:bg-gray-200 text-gray-700 transition flex items-center gap-1">
                                <i class="fa-solid fa-rotate"></i> Nuevo Diseño
                            </button>

                            <button type="button" @click="removeModule(idx)"
                                    title="Eliminar módulo"
                                    class="p-2 rounded-lg text-xs font-bold text-red-500 hover:bg-red-50 transition">
                                <i class="fa-solid fa-trash-can"></i>
                            </button>
                        </div>
                    </div>

                    <!-- PANEL H: HISTORIAL DE VERSIONES / DESHACER -->
                    <div x-show="mod.showHistory && (mod.history || []).length > 0" style="display: none;"
                         class="p-4 bg-slate-100 border-b border-slate-200 space-y-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h5 class="text-xs font-black uppercase text-slate-900">
                                    <i class="fa-solid fa-clock-rotate-left text-slate-600 mr-1"></i> Versiones anteriores de este módulo (sesión actual)
                                </h5>
                                <p class="text-[11px] text-slate-600">
                                    Puedes <strong>Restaurar</strong> una versión previa o <strong>Duplicarla aparte</strong> para comparar ambos diseños antes de guardar la página.
                                </p>
                            </div>
                            <button type="button" @click="mod.showHistory = false" class="text-xs font-bold text-slate-500 hover:text-slate-900">Cerrar</button>
                        </div>

                        <div class="space-y-1.5">
                            <template x-for="(snap, hIdx) in (mod.history || [])" :key="snap.uid">
                                <div class="bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs">
                                    <div class="min-w-0">
                                        <span class="font-bold text-slate-900" x-text="snap.label"></span>
                                        <span class="text-[11px] text-slate-500 ml-2" x-text="snap.at + ' · ' + snap.html.length.toLocaleString('es-MX') + ' car.'"></span>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <button type="button" @click="duplicateHistoryVersion(idx, hIdx)"
                                                class="px-2.5 py-1 rounded-lg bg-sky-50 hover:bg-sky-100 text-sky-800 border border-sky-200 font-bold text-[11px] transition">
                                            <i class="fa-regular fa-clone mr-1"></i> Duplicar para comparar
                                        </button>
                                        <button type="button" @click="restoreModuleVersion(idx, hIdx)"
                                                class="px-2.5 py-1 rounded-lg bg-slate-900 hover:bg-indigo-600 text-white font-bold text-[11px] transition">
                                            <i class="fa-solid fa-rotate-left mr-1"></i> Restaurar
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- PANEL A: CAMBIADOR RÁPIDO DE ÍCONOS Y FOTOS (0 TOKENS) -->
                    <div x-show="mod.showVisuals" style="display: none;" class="p-4 bg-emerald-50/60 border-b border-emerald-100 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h5 class="text-xs font-black uppercase text-emerald-950">
                                    <i class="fa-solid fa-bolt text-amber-500 mr-1"></i> Cambiador Instantáneo de Íconos e Imágenes (0 saldo IA)
                                </h5>
                                <p class="text-[11px] text-emerald-800">
                                    Cambia cualquier ícono FontAwesome detectado por otro ícono o por una foto de tu Biblioteca.
                                </p>
                            </div>
                            <button type="button" @click="mod.showVisuals = false" class="text-xs font-bold text-gray-500 hover:text-gray-800">Cerrar</button>
                        </div>

                        <div x-show="extractIconsFromModule(mod.html).length === 0"
                             class="text-xs text-emerald-800/80 bg-white p-3 rounded-xl border border-emerald-200">
                            No se detectaron etiquetas <code class="font-mono"><i class="fa-..."></i></code> en este módulo. Si deseas reemplazar imágenes o eliminar elementos, usa <strong>Prompt de Ajuste</strong> o <strong>Ajustar con IA</strong>.
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-2.5" x-show="extractIconsFromModule(mod.html).length > 0">
                            <template x-for="(ic, icIdx) in extractIconsFromModule(mod.html)" :key="icIdx">
                                <div class="bg-white p-3 rounded-xl border border-emerald-200 shadow-sm flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <span class="w-9 h-9 rounded-xl bg-emerald-600 text-white flex items-center justify-center text-base shrink-0">
                                            <i :class="ic.fullClass"></i>
                                        </span>
                                        <div class="truncate">
                                            <span class="block text-[11px] font-black text-gray-800" x-text="'Elemento #' + (icIdx + 1)"></span>
                                            <span class="block text-[10px] font-mono text-gray-400 truncate" x-text="ic.shortName"></span>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-1 shrink-0">
                                        <button type="button" @click="openQuickIconSwapper(idx, icIdx, ic.fullClass)"
                                                class="px-2 py-1 bg-indigo-50 hover:bg-indigo-600 text-indigo-700 hover:text-white rounded-lg text-[10px] font-bold transition">
                                            Ícono
                                        </button>
                                        <button type="button" @click="openQuickIconToImageSwapper(idx, icIdx)"
                                                class="px-2 py-1 bg-amber-50 hover:bg-amber-600 text-amber-800 hover:text-white rounded-lg text-[10px] font-bold transition">
                                            Foto
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- PANEL B: AJUSTAR DISEÑO ACTUAL CON IA INTERNA (REFORZADO CON REGLAS, IMÁGENES Y RESPALDO) -->
                    <div x-show="mod.showRefine" style="display: none;" class="p-4 sm:p-5 bg-purple-50/80 border-b border-purple-200 space-y-3.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h5 class="text-xs font-black uppercase text-purple-950 flex items-center gap-1.5">
                                    <i class="fa-solid fa-wand-magic-sparkles text-purple-600"></i>
                                    Ajuste Quirúrgico con IA Interna (con respaldo automático)
                                </h5>
                                <p class="text-[11px] text-purple-800">
                                    Antes de aplicar el cambio se guarda automáticamente la versión actual en <strong>Historial</strong> para que puedas volver atrás en 1 clic.
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <button type="button" @click="openMediaPicker('refine', idx)"
                                        class="px-2.5 py-1.5 bg-white border border-purple-200 rounded-lg text-[11px] font-bold text-purple-700 hover:bg-purple-100">
                                    <i class="fa-solid fa-images mr-1"></i> Adjuntar Fotos (<span x-text="(mod.refineImages || []).length"></span>)
                                </button>
                                <button type="button"
                                        @click="$dispatch('open-module-prompt', { sourceKey: 'modular', index: idx, title: mod.title, html: mod.html })"
                                        class="px-2.5 py-1.5 bg-amber-100 border border-amber-300 rounded-lg text-[11px] font-bold text-amber-900 hover:bg-amber-200">
                                    Usar Prompt externo
                                </button>
                            </div>
                        </div>

                        <!-- Tipo de módulo + Chips rápidos -->
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5 items-start">
                            <div class="md:col-span-4">
                                <input type="text" x-model="mod.refineLabel"
                                       placeholder="Tipo (ej. Tabla de precios, Galería...)"
                                       class="w-full rounded-xl border-purple-200 bg-white text-xs py-2 px-3 focus:border-purple-600 focus:ring-purple-600">
                            </div>
                            <div class="md:col-span-8 flex flex-wrap gap-1.5">
                                <button type="button" @click="appendRefineChip(idx, 'Cambia únicamente estos textos/precios manteniendo intacto lo demás: ')"
                                        class="px-2 py-1 rounded-lg bg-white hover:bg-indigo-50 text-indigo-800 border border-indigo-200 text-[10px] font-bold transition">+ Textos / Precios</button>
                                <button type="button" @click="appendRefineChip(idx, 'Agrega una tarjeta/plan adicional copiando las clases exactas de las existentes: ')"
                                        class="px-2 py-1 rounded-lg bg-white hover:bg-indigo-50 text-indigo-800 border border-indigo-200 text-[10px] font-bold transition">+ Tarjeta / Plan</button>
                                <button type="button" @click="appendRefineChip(idx, 'Elimina el elemento indicado y reajusta grid-cols para evitar huecos: ')"
                                        class="px-2 py-1 rounded-lg bg-white hover:bg-rose-50 text-rose-800 border border-rose-200 text-[10px] font-bold transition">- Quitar elemento</button>
                                <button type="button" @click="appendRefineChip(idx, 'Mejora el contraste de textos y botones sobre el fondo actual: ')"
                                        class="px-2 py-1 rounded-lg bg-white hover:bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-bold transition">+ Contraste</button>
                                <button type="button" @click="appendRefineChip(idx, 'Haz la sección más compacta (menor padding vertical) manteniendo diseño móvil.')"
                                        class="px-2 py-1 rounded-lg bg-white hover:bg-gray-100 text-gray-700 border border-gray-200 text-[10px] font-bold transition">+ Compactar</button>
                            </div>
                        </div>

                        <!-- Instrucción principal (multi-línea) -->
                        <div class="space-y-1">
                            <textarea x-model="mod.refinePrompt" rows="3"
                                      placeholder="Ej. Cambia únicamente el precio del Plan Pro de $4,900 a $5,400 MXN y agrega 'Soporte prioritario' en su lista."
                                      class="w-full rounded-xl border-purple-300 text-xs py-2.5 px-3 bg-white focus:border-purple-600 focus:ring-purple-600 leading-relaxed"></textarea>
                            <div class="flex flex-wrap justify-between items-center text-[10px]"
                                 :class="composeRefineInstruction(mod).length > 1500 ? 'text-rose-700 font-bold' : 'text-purple-700/80'">
                                <span>
                                    <span x-show="composeRefineInstruction(mod).length <= 1500">Se añadirán las reglas de preservación seleccionadas abajo al enviar.</span>
                                    <span x-show="composeRefineInstruction(mod).length > 1500">Aviso: la instrucción supera 1,500 car. (acórtala o usa el Archivo 5 / Prompt externo).</span>
                                </span>
                                <span class="font-mono" x-text="composeRefineInstruction(mod).length + ' / 1500 car.'"></span>
                            </div>
                        </div>

                        <!-- Reglas de preservación -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2 text-[11px]">
                            <label class="flex items-center gap-2 px-2.5 py-2 rounded-xl bg-white border border-purple-200 cursor-pointer">
                                <input type="checkbox" x-model="mod.refineOpts.keepDesign" class="rounded text-purple-600">
                                <span class="font-semibold text-gray-800">Conservar clases y diseño</span>
                            </label>
                            <label class="flex items-center gap-2 px-2.5 py-2 rounded-xl bg-white border border-purple-200 cursor-pointer">
                                <input type="checkbox" x-model="mod.refineOpts.keepColors" class="rounded text-purple-600">
                                <span class="font-semibold text-gray-800">Mantener colores/contraste</span>
                            </label>
                            <label class="flex items-center gap-2 px-2.5 py-2 rounded-xl bg-white border border-purple-200 cursor-pointer">
                                <input type="checkbox" x-model="mod.refineOpts.keepAlpine" class="rounded text-purple-600">
                                <span class="font-semibold text-gray-800">Preservar Alpine y plugins</span>
                            </label>
                            <label class="flex items-center gap-2 px-2.5 py-2 rounded-xl bg-white border border-purple-200 cursor-pointer">
                                <input type="checkbox" x-model="mod.refineOpts.keepForms" class="rounded text-purple-600">
                                <span class="font-semibold text-gray-800">Proteger CRM / Turnstile</span>
                            </label>
                        </div>

                        <!-- Imágenes actuales detectadas en el bloque (Mantener / Cambiar / Eliminar) -->
                        <div x-show="(mod.refineDetectedImages || []).length > 0" class="space-y-2">
                            <button type="button" @click="mod.refineShowDetectedImgs = !mod.refineShowDetectedImgs"
                                    class="inline-flex items-center gap-1.5 text-[11px] font-bold text-purple-900 hover:text-purple-700">
                                <i class="fa-solid" :class="mod.refineShowDetectedImgs ? 'fa-chevron-down' : 'fa-chevron-right'"></i>
                                <span>Imágenes actuales en este bloque (<span x-text="(mod.refineDetectedImages || []).length"></span>) — Mantener / Cambiar / Eliminar</span>
                            </button>

                            <div x-show="mod.refineShowDetectedImgs" style="display: none;" class="space-y-2">
                                <template x-for="(dImg, dIdx) in (mod.refineDetectedImages || [])" :key="dImg.uid">
                                    <div class="p-2.5 rounded-xl border bg-white flex flex-col gap-2"
                                         :class="dImg.action === 'delete' ? 'border-rose-300 bg-rose-50/70' : (dImg.action === 'replace' ? 'border-amber-300 bg-amber-50/60' : 'border-purple-200')">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div class="flex items-center gap-2 min-w-0">
                                                <img :src="dImg.src" class="w-9 h-9 rounded-lg object-cover border border-gray-200 shrink-0"
                                                     :class="dImg.action === 'delete' ? 'opacity-40 grayscale' : ''">
                                                <div class="min-w-0">
                                                    <span class="block text-[11px] font-bold text-gray-800" x-text="'Imagen #' + dImg.pos + (dImg.alt ? ' · ' + dImg.alt : '')"></span>
                                                    <span class="block text-[10px] font-mono text-gray-500 truncate max-w-[260px]" x-text="dImg.src"></span>
                                                </div>
                                            </div>
                                            <div class="inline-flex bg-gray-100 p-0.5 rounded-lg text-[10px] font-bold shrink-0">
                                                <button type="button" @click="dImg.action = 'keep'" :class="dImg.action === 'keep' ? 'bg-slate-800 text-white' : 'text-gray-600'" class="px-2 py-1 rounded">Mantener</button>
                                                <button type="button" @click="dImg.action = 'replace'" :class="dImg.action === 'replace' ? 'bg-amber-500 text-slate-950' : 'text-gray-600'" class="px-2 py-1 rounded">Cambiar</button>
                                                <button type="button" @click="dImg.action = 'delete'" :class="dImg.action === 'delete' ? 'bg-rose-600 text-white' : 'text-gray-600'" class="px-2 py-1 rounded">Eliminar</button>
                                            </div>
                                        </div>
                                        <div x-show="dImg.action === 'replace'" style="display: none;" class="flex gap-1.5">
                                            <input type="url" x-model="dImg.newUrl" placeholder="Nueva URL (https://...)"
                                                   class="flex-1 min-w-0 px-2.5 py-1.5 bg-white rounded-lg border border-amber-300 text-[11px] font-mono">
                                            <button type="button" @click="openMediaPicker('refine_replace', idx, dIdx)"
                                                    class="px-2.5 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 rounded-lg text-[11px] font-bold shrink-0">
                                                <i class="fa-solid fa-images"></i>
                                            </button>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <!-- Miniaturas adjuntas nuevas -->
                        <div x-show="(mod.refineImages || []).length > 0" class="flex flex-wrap gap-2">
                            <template x-for="(rUrl, rIdx) in (mod.refineImages || [])" :key="rUrl + '_' + rIdx">
                                <div class="relative w-12 h-12 rounded-lg overflow-hidden border border-purple-300 bg-white">
                                    <img :src="rUrl" class="w-full h-full object-cover">
                                    <button type="button" @click="mod.refineImages.splice(rIdx, 1)"
                                            class="absolute top-0.5 right-0.5 w-4 h-4 rounded-full bg-red-600 text-white text-[9px] flex items-center justify-center">
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                </div>
                            </template>
                        </div>

                        <!-- Botonera inferior de Ajuste con IA -->
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <select x-model="mod.refineModel"
                                        class="rounded-xl border-purple-200 text-xs font-semibold py-2 px-3 bg-white">
                                    <?php $__currentLoopData = $aiModels; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $info): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($key); ?>"><?php echo e($info['label']); ?></option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                                <button type="button" @click="duplicateModule(idx)"
                                        class="px-3 py-2 bg-white hover:bg-sky-50 text-sky-800 border border-sky-200 rounded-xl text-xs font-bold transition">
                                    <i class="fa-regular fa-clone mr-1"></i> Duplicar antes de cambiar
                                </button>
                            </div>

                            <button type="button" @click="refineExistingModule(idx)" :disabled="mod.refining"
                                    class="px-5 py-2.5 bg-purple-600 hover:bg-purple-700 disabled:opacity-50 text-white text-xs font-black rounded-xl shadow transition flex items-center justify-center gap-1.5 shrink-0">
                                <i class="fa-solid fa-spinner fa-spin" x-show="mod.refining"></i>
                                <i class="fa-solid fa-paper-plane" x-show="!mod.refining"></i>
                                <span x-text="mod.refining ? 'Aplicando cambio...' : 'Aplicar Ajuste'"></span>
                            </button>
                        </div>
                    </div>

                    <!-- PANEL C: EDITOR HTML DEL BLOQUE -->
                    <div x-show="mod.showCode" style="display: none;" class="p-4 bg-slate-950 space-y-2">
                        <div class="flex flex-wrap justify-between items-center gap-2 text-[11px] text-slate-400">
                            <span>Código HTML exclusivo de este módulo:</span>
                            <div class="flex items-center gap-3">
                                <button type="button" @click="saveModuleSnapshot(idx, 'Edición manual HTML')"
                                        class="text-emerald-400 hover:underline">
                                    <i class="fa-solid fa-floppy-disk mr-1"></i> Guardar punto en historial
                                </button>
                                <button type="button" @click="mod.bg = (mod.bg === 'dark' ? 'light' : 'dark'); syncModulesToRaw()"
                                        class="text-indigo-400 hover:underline">
                                    Cambiar etiqueta de contraste (<span x-text="mod.bg"></span>)
                                </button>
                            </div>
                        </div>
                        <textarea x-model="mod.html" @input="syncModulesToRaw()" rows="9"
                                  class="w-full font-mono text-xs bg-slate-900 text-emerald-400 p-3.5 rounded-xl border border-slate-800 focus:outline-none focus:border-indigo-500"></textarea>
                    </div>
                </div>
            </template>

            <!-- Barra inferior -->
            <template x-if="modules.length > 0">
                <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
                    <button type="button" @click="openAddModal(null)"
                            class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-md transition flex items-center gap-2">
                        <i class="fa-solid fa-plus-circle"></i> + Agregar Siguiente Módulo Guiado
                    </button>
                    <button type="button" @click="$dispatch('open-prompt-builder', { pageType: 'single_module' })"
                            class="px-4 py-2.5 bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200 text-xs font-bold rounded-xl transition flex items-center gap-2">
                        <i class="fa-solid fa-terminal"></i> + Prompt Módulo Nuevo
                    </button>
                    <button type="button" @click="openFreeModal()"
                            class="px-4 py-2.5 bg-purple-600 hover:bg-purple-700 text-white text-xs font-bold rounded-xl shadow transition flex items-center gap-2">
                        <i class="fa-solid fa-sparkles"></i> + Módulo Libre
                    </button>
                    <button type="button" @click="addEmptyManualBlock()"
                            class="px-4 py-2.5 bg-white hover:bg-gray-100 text-gray-700 border border-gray-200 text-xs font-bold rounded-xl transition flex items-center gap-2">
                        <i class="fa-solid fa-code"></i> + Bloque HTML Manual
                    </button>
                </div>
            </template>
        </div>

        <!-- =====================================================================
             VISTA 2: CODEMIRROR COMPLETO
             ===================================================================== -->
        <div x-show="viewMode === 'raw'" class="border border-gray-200 rounded-xl overflow-hidden shadow-sm">
            <textarea x-ref="rawTextarea" name="content" id="content" class="hidden"></textarea>
        </div>

        <!-- =====================================================================
             MODAL 1: CONSTRUCTOR DE NUEVO MÓDULO CON IA
             ===================================================================== -->
        <div x-show="modalOpen" style="display: none;"
             @click.self="if(!loading && !mediaPickerOpen && !iconPickerOpen) modalOpen = false"
             class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/75 backdrop-blur-sm flex items-center justify-center p-2 sm:p-4">
            <div class="bg-white rounded-2xl sm:rounded-3xl max-w-4xl w-full p-4 sm:p-7 shadow-2xl border border-gray-100 space-y-5 max-h-[92vh] overflow-y-auto">

                <div class="flex items-center justify-between border-b border-gray-100 pb-4 sticky top-0 bg-white z-10">
                    <div class="flex items-center gap-3">
                        <span class="w-10 h-10 rounded-2xl bg-indigo-100 text-indigo-600 flex items-center justify-center text-lg shrink-0">
                            <i class="fa-solid fa-cubes"></i>
                        </span>
                        <div>
                            <h3 class="text-base sm:text-lg font-black text-gray-900"
                                x-text="replaceIndex !== null ? 'Nuevo Diseño para Módulo #' + (replaceIndex + 1) : (builder.group === 'custom_free' ? 'Módulo Abierto / Libre con IA' : 'Agregar Nuevo Módulo con IA')"></h3>
                            <p class="text-xs text-gray-500">
                                Elige el grupo, composición, multimedia con ubicación exacta e instrucciones adicionales.
                            </p>
                        </div>
                    </div>
                    <button type="button" @click="modalOpen = false" :disabled="loading" class="text-gray-400 hover:text-gray-700 p-1">
                        <i class="fa-solid fa-xmark text-xl"></i>
                    </button>
                </div>

                <!-- 1. GRUPO -->
                <div class="space-y-2">
                    <label class="block text-xs font-black uppercase tracking-wider text-gray-700">1. ¿Qué tipo de módulo deseas agregar?</label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-2">
                        <template x-for="grp in catalogGroups" :key="grp.key">
                            <button type="button" @click="selectGroup(grp.key)"
                                    :class="builder.group === grp.key ? 'bg-indigo-600 text-white border-indigo-600 shadow-md' : 'bg-gray-50 text-gray-700 border-gray-200 hover:border-indigo-300'"
                                    class="p-2.5 rounded-2xl border text-center transition flex flex-col items-center justify-center gap-1.5">
                                <i class="fa-solid text-sm" :class="grp.icon"></i>
                                <span class="text-[10px] font-extrabold leading-tight" x-text="grp.label"></span>
                            </button>
                        </template>
                    </div>
                </div>

                <!-- 2. VARIANTE + MODELO + ESTILO VISUAL -->
                <div class="bg-slate-50 p-4 rounded-2xl border border-slate-200 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="block text-xs font-black uppercase tracking-wider text-slate-800">2. Composición y Modelo IA</label>
                        <select x-model="builder.model" class="rounded-xl border-gray-300 text-xs font-semibold py-1.5 px-3 bg-white">
                            <?php $__currentLoopData = $aiModels; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $info): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($key); ?>"><?php echo e($info['label']); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                        <template x-for="v in currentGroupVariants()" :key="v.key">
                            <label @click="builder.variant = v.key"
                                   :class="builder.variant === v.key ? 'border-indigo-600 ring-2 ring-indigo-500/20 bg-white' : 'border-gray-200 bg-white/70 hover:border-indigo-300'"
                                   class="flex items-start gap-3 p-3 rounded-xl border cursor-pointer transition">
                                <input type="radio" name="module_variant" :value="v.key" x-model="builder.variant" class="mt-1 text-indigo-600">
                                <div>
                                    <span class="block text-xs font-black text-gray-900" x-text="v.title"></span>
                                    <span class="block text-[11px] text-gray-500 leading-snug mt-0.5" x-text="v.desc"></span>
                                </div>
                            </label>
                        </template>
                    </div>

                    <div x-show="['services', 'corporate_info', 'pricing'].includes(builder.group)"
                         class="pt-3 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <span class="text-xs font-bold text-slate-700">¿Qué elemento visual prefieres en las tarjetas?</span>
                        <div class="inline-flex rounded-xl bg-white p-1 border border-slate-200">
                            <button type="button" @click="builder.fields.visual_style = 'icons'"
                                    :class="builder.fields.visual_style === 'icons' ? 'bg-indigo-600 text-white' : 'text-gray-600'"
                                    class="px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5">
                                <i class="fa-solid fa-icons"></i> Íconos
                            </button>
                            <button type="button" @click="builder.fields.visual_style = 'images'"
                                    :class="builder.fields.visual_style === 'images' ? 'bg-indigo-600 text-white' : 'text-gray-600'"
                                    class="px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5">
                                <i class="fa-solid fa-image"></i> Imágenes
                            </button>
                            <button type="button" @click="builder.fields.visual_style = 'mixed'"
                                    :class="builder.fields.visual_style === 'mixed' ? 'bg-indigo-600 text-white' : 'text-gray-600'"
                                    class="px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5">
                                <i class="fa-solid fa-layer-group"></i> Mixto
                            </button>
                        </div>
                    </div>
                </div>

                <!-- 3. CAMPOS ESPECÍFICOS -->

                <!-- A. MÓDULO ABIERTO / LIBRE -->
                <div x-show="builder.group === 'custom_free'" style="display: none;"
                     class="space-y-3 bg-purple-50/70 p-5 rounded-2xl border border-purple-200">
                    <div>
                        <label class="block text-xs font-black uppercase text-purple-950 mb-1">
                            Describe con tus palabras el módulo que necesitas *
                        </label>
                        <textarea x-model="builder.fields.free_description" rows="4"
                                  placeholder="Ej. Una sección de comparativa interactiva entre Plan Básico y Plan Pro con un switch mensual/anual, lista de beneficios con checks verdes y botón que lleve a #contacto..."
                                  class="w-full rounded-xl border-purple-300 text-sm bg-white focus:border-purple-600"></textarea>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <input type="text" x-model="builder.fields.section_title" placeholder="Título sugerido (opcional)" class="rounded-xl border-purple-200 text-xs bg-white">
                        <select x-model="builder.fields.bg_preference" class="rounded-xl border-purple-200 text-xs bg-white font-semibold">
                            <option value="auto">Fondo automático (alternar contraste)</option>
                            <option value="light">Fondo claro (bg-white / bg-brandBg)</option>
                            <option value="dark">Fondo oscuro (bg-brandDark)</option>
                        </select>
                    </div>
                </div>

                <!-- B. HERO -->
                <div x-show="builder.group === 'hero'" class="space-y-4 bg-indigo-50/40 p-5 rounded-2xl border border-indigo-100">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-3">
                            <label class="block text-xs font-bold uppercase text-indigo-950 mb-1.5">Tipo de Hero</label>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                <button type="button" @click="builder.fields.page_context = 'home'"
                                        :class="builder.fields.page_context === 'home' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-gray-700 border-gray-200'"
                                        class="p-2.5 rounded-xl border text-xs font-bold text-left transition">
                                    <i class="fa-solid fa-house mr-1"></i> Página de Inicio
                                </button>
                                <button type="button" @click="builder.fields.page_context = 'landing'"
                                        :class="builder.fields.page_context === 'landing' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-gray-700 border-gray-200'"
                                        class="p-2.5 rounded-xl border text-xs font-bold text-left transition">
                                    <i class="fa-solid fa-rocket mr-1"></i> Landing de Conversión
                                </button>
                                <button type="button" @click="builder.fields.page_context = 'interior'"
                                        :class="builder.fields.page_context === 'interior' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-gray-700 border-gray-200'"
                                        class="p-2.5 rounded-xl border text-xs font-bold text-left transition">
                                    <i class="fa-solid fa-file-lines mr-1"></i> Página Interior
                                </button>
                            </div>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold uppercase text-gray-700 mb-1">Título Principal (H1) *</label>
                            <input type="text" x-model="builder.fields.headline" placeholder="Ej. Estética canina profesional y libre de estrés" class="w-full rounded-xl border-gray-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-700 mb-1">Insignia Superior</label>
                            <input type="text" x-model="builder.fields.badge" placeholder="Ej. Atención Especializada" class="w-full rounded-xl border-gray-300 text-sm">
                        </div>
                        <div class="sm:col-span-3">
                            <label class="block text-xs font-bold uppercase text-gray-700 mb-1">Subtítulo / Promesa</label>
                            <textarea x-model="builder.fields.subheadline" rows="2" class="w-full rounded-xl border-gray-300 text-sm"></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-700 mb-1">Botón Principal</label>
                            <input type="text" x-model="builder.fields.cta_primary" placeholder="Ej. Cotizar por WhatsApp" class="w-full rounded-xl border-gray-300 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-700 mb-1">Botón Secundario</label>
                            <input type="text" x-model="builder.fields.cta_secondary" placeholder="Ej. Ver Servicios" class="w-full rounded-xl border-gray-300 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-700 mb-1">Métricas / Respaldo</label>
                            <input type="text" x-model="builder.fields.metrics" placeholder="Ej. +1,000 clientes felices" class="w-full rounded-xl border-gray-300 text-xs">
                        </div>

                        <div x-show="builder.variant === 'hero_video'" class="sm:col-span-3 pt-2 border-t border-indigo-200 flex flex-col sm:flex-row gap-2 items-center">
                            <input type="url" x-model="builder.media_video_url" placeholder="URL del video de fondo (.mp4 / .webm)" class="flex-1 w-full rounded-xl border-indigo-300 text-xs font-mono bg-white">
                            <button type="button" @click="openMediaPicker('video')"
                                    class="px-3.5 py-2 bg-indigo-600 text-white rounded-xl text-xs font-bold shrink-0">
                                <i class="fa-solid fa-film mr-1"></i> Elegir video de Biblioteca
                            </button>
                        </div>
                    </div>
                </div>

                <!-- C. INFORMATIVO / CORPORATIVO -->
                <div x-show="builder.group === 'corporate_info'" style="display: none;" class="space-y-4 bg-emerald-50/40 p-5 rounded-2xl border border-emerald-100">
                    <div>
                        <label class="block text-xs font-bold uppercase text-emerald-950 mb-2">¿Qué deseas mostrar?</label>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="pil in ['Quiénes Somos / Historia', 'Misión y Visión', 'Valores / Filosofía', 'Cifras de Autoridad']" :key="pil">
                                <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-white border border-gray-200 text-xs font-bold text-gray-700 cursor-pointer">
                                    <input type="checkbox" :value="pil" x-model="builder.fields.pillars" class="rounded text-emerald-600">
                                    <span x-text="pil"></span>
                                </label>
                            </template>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold uppercase text-gray-700 mb-1">Quiénes somos / Resumen *</label>
                            <textarea x-model="builder.fields.about_text" rows="2" class="w-full rounded-xl border-gray-300 text-sm"></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-700 mb-1">Misión y Visión</label>
                            <textarea x-model="builder.fields.mission_vision" rows="2" class="w-full rounded-xl border-gray-300 text-xs"></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-700 mb-1">Valores o Cifras</label>
                            <textarea x-model="builder.fields.stats_values" rows="2" class="w-full rounded-xl border-gray-300 text-xs"></textarea>
                        </div>
                    </div>
                </div>

                <!-- D. PRECIOS -->
                <div x-show="builder.group === 'pricing'" style="display: none;" class="space-y-4 bg-amber-50/50 p-5 rounded-2xl border border-amber-200">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-700 mb-1">Título de Precios</label>
                            <input type="text" x-model="builder.fields.section_title" placeholder="Ej. Nuestros Paquetes" class="w-full rounded-xl border-gray-300 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-700 mb-1">Subtítulo / Nota</label>
                            <input type="text" x-model="builder.fields.section_subtitle" class="w-full rounded-xl border-gray-300 text-xs">
                        </div>
                    </div>
                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-black uppercase text-amber-950">Lista de Planes / Paquetes</span>
                            <button type="button" @click="addPricingItem()" class="px-3 py-1.5 bg-amber-600 text-white rounded-xl text-xs font-bold">+ Agregar Plan</button>
                        </div>
                        <template x-for="(item, idx) in builder.pricingItems" :key="idx">
                            <div class="p-3 bg-white rounded-xl border border-amber-200 space-y-2">
                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
                                    <input type="text" x-model="item.name" placeholder="Nombre del Plan *" class="sm:col-span-4 rounded-lg border-gray-300 text-xs font-bold">
                                    <input type="text" x-model="item.price" placeholder="Precio (ej. $450 MXN)" class="sm:col-span-3 rounded-lg border-gray-300 text-xs font-mono">
                                    <input type="text" x-model="item.cta" placeholder="Texto botón" class="sm:col-span-3 rounded-lg border-gray-300 text-xs">
                                    <div class="sm:col-span-2 flex items-center justify-end gap-2">
                                        <label class="inline-flex items-center gap-1 text-[11px] font-bold text-amber-800">
                                            <input type="checkbox" x-model="item.featured" class="rounded text-amber-600"> Destacado
                                        </label>
                                        <button type="button" @click="builder.pricingItems.splice(idx, 1)" class="text-red-500 p-1"><i class="fa-solid fa-trash-can text-xs"></i></button>
                                    </div>
                                </div>
                                <input type="text" x-model="item.desc" placeholder="Descripción y qué incluye separado por comas" class="w-full rounded-lg border-gray-200 text-xs">
                            </div>
                        </template>
                    </div>
                </div>

                <!-- E. SERVICIOS / PASOS / FAQ / CONTACTO -->
                <div x-show="['services', 'steps', 'interactive_trust', 'contact'].includes(builder.group)"
                     class="space-y-4 bg-gray-50 p-5 rounded-2xl border border-gray-200">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-700 mb-1">Título de la Sección</label>
                            <input type="text" x-model="builder.fields.section_title" placeholder="Ej. Nuestros servicios" class="w-full rounded-xl border-gray-300 text-sm">
                        </div>
                        <div x-show="builder.variant === 'services_circle_cards'">
                            <label class="block text-xs font-bold uppercase text-gray-700 mb-1">Texto del botón en cada tarjeta</label>
                            <input type="text" x-model="builder.fields.button_text" placeholder="Ej. Ver más" class="w-full rounded-xl border-gray-300 text-sm">
                        </div>
                        <div x-show="builder.variant !== 'services_circle_cards'">
                            <label class="block text-xs font-bold uppercase text-gray-700 mb-1">Contexto / Subtítulo</label>
                            <input type="text" x-model="builder.fields.notes" placeholder="Ej. Atención para cada tipo de necesidad" class="w-full rounded-xl border-gray-300 text-sm">
                        </div>
                    </div>

                    <div x-show="builder.group !== 'contact'" class="space-y-2.5 pt-2 border-t border-gray-200">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-xs font-bold uppercase text-gray-700">
                                Elementos a mostrar (elige ícono o foto para cada uno)
                            </span>
                            <button type="button" @click="builder.genericItems.push({ title: '', desc: '', icon: 'fa-solid fa-star', image: '' })"
                                    class="px-3 py-1 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold">
                                + Agregar Fila
                            </button>
                        </div>

                        <template x-for="(gItem, gIdx) in builder.genericItems" :key="gIdx">
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center bg-white p-2.5 rounded-xl border border-gray-200">
                                <div class="sm:col-span-2 flex items-center gap-1">
                                    <button type="button" @click="openBuilderRowIconPicker(gIdx)"
                                            title="Elegir ícono"
                                            class="w-9 h-9 rounded-lg border border-gray-300 bg-gray-50 hover:bg-indigo-50 flex items-center justify-center text-indigo-600 shrink-0">
                                        <i :class="gItem.icon || 'fa-solid fa-star'"></i>
                                    </button>
                                    <button type="button" @click="openMediaPicker('row_image', gIdx)"
                                            title="Elegir foto"
                                            class="w-9 h-9 rounded-lg border border-gray-300 bg-gray-50 hover:bg-amber-50 flex items-center justify-center text-amber-600 overflow-hidden shrink-0">
                                        <template x-if="gItem.image">
                                            <img :src="gItem.image" class="w-full h-full object-cover">
                                        </template>
                                        <template x-if="!gItem.image">
                                            <i class="fa-solid fa-image text-xs"></i>
                                        </template>
                                    </button>
                                </div>

                                <input type="text" x-model="gItem.title" :placeholder="'Título #' + (gIdx + 1)" class="sm:col-span-4 rounded-lg border-gray-300 text-xs font-semibold">
                                <input type="text" x-model="gItem.desc" placeholder="Descripción (opcional)" class="sm:col-span-5 rounded-lg border-gray-300 text-xs">
                                <button type="button" @click="builder.genericItems.splice(gIdx, 1)" class="sm:col-span-1 text-red-500 hover:text-red-700 text-center">
                                    <i class="fa-solid fa-trash-can text-xs"></i>
                                </button>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- 4. MULTIMEDIA DEL MÓDULO: IMÁGENES CON UBICACIÓN Y VIDEOS DE YOUTUBE -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="bg-blue-50/50 p-4 rounded-2xl border border-blue-200 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-black uppercase text-blue-950">Imágenes con ubicación</span>
                            <button type="button" @click="openMediaPicker('image')"
                                    class="px-2.5 py-1 bg-white hover:bg-blue-600 hover:text-white text-blue-700 border border-blue-200 rounded-lg text-[11px] font-bold transition">
                                <i class="fa-solid fa-images mr-1"></i> Biblioteca (<span x-text="builder.images.length"></span>)
                            </button>
                        </div>

                        <div class="flex gap-1.5">
                            <input type="url" x-model="newBuilderImgUrl" placeholder="Pegar URL (https://...)"
                                   @keydown.enter.prevent="addBuilderImage()"
                                   class="flex-1 min-w-0 rounded-lg border-blue-200 bg-white text-[11px] font-mono">
                            <button type="button" @click="addBuilderImage()" class="px-3 py-1.5 bg-blue-600 text-white rounded-lg text-[11px] font-bold shrink-0">+ Añadir</button>
                        </div>

                        <div class="space-y-1.5 max-h-36 overflow-y-auto" x-show="builder.images.length > 0">
                            <template x-for="(bImg, biIdx) in builder.images" :key="bImg._uid">
                                <div class="flex items-center gap-2 bg-white p-1.5 rounded-lg border border-blue-200">
                                    <img :src="bImg.url" class="w-9 h-9 rounded object-cover shrink-0 bg-gray-100">
                                    <input type="text" x-model="bImg.note" placeholder="Dónde ponerla (ej. Hero, Tarjeta 1)"
                                           class="flex-1 min-w-0 px-2 py-1 rounded border-gray-200 text-[11px]">
                                    <button type="button" @click="builder.images.splice(biIdx, 1)" class="text-red-500 p-1"><i class="fa-solid fa-xmark text-xs"></i></button>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="bg-rose-50/50 p-4 rounded-2xl border border-rose-200 space-y-2.5">
                        <span class="block text-xs font-black uppercase text-rose-950">Videos de YouTube (Opcional)</span>
                        <div class="flex gap-1.5">
                            <input type="url" x-model="newBuilderVidUrl" placeholder="https://www.youtube.com/watch?v=..."
                                   @keydown.enter.prevent="addBuilderVideo()"
                                   class="flex-1 min-w-0 rounded-lg border-rose-200 bg-white text-[11px] font-mono">
                            <button type="button" @click="addBuilderVideo()" class="px-3 py-1.5 bg-rose-600 text-white rounded-lg text-[11px] font-bold shrink-0">+ Video</button>
                        </div>

                        <div class="space-y-1.5 max-h-36 overflow-y-auto" x-show="builder.videos.length > 0">
                            <template x-for="(bVid, bvIdx) in builder.videos" :key="bVid._uid">
                                <div class="flex items-center gap-2 bg-white p-1.5 rounded-lg border border-rose-200">
                                    <i class="fa-brands fa-youtube text-red-600 text-base shrink-0 pl-1"></i>
                                    <input type="text" x-model="bVid.title" placeholder="Título o ubicación"
                                           class="flex-1 min-w-0 px-2 py-1 rounded border-gray-200 text-[11px]">
                                    <button type="button" @click="builder.videos.splice(bvIdx, 1)" class="text-red-500 p-1"><i class="fa-solid fa-xmark text-xs"></i></button>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- 5. DETALLES ADICIONALES UNIVERSAL -->
                <div class="bg-amber-50/70 p-4 rounded-2xl border border-amber-200 space-y-1.5">
                    <label class="block text-xs font-black uppercase text-amber-950">
                        ¿Alguna otra explicación o detalle adicional para este módulo? (Opcional)
                    </label>
                    <textarea x-model="builder.fields.extra_notes" rows="2"
                              placeholder="Ej. Usa fondo morado oscuro, botones en color lila con texto negro, o agrega un badge de 'Más solicitado'..."
                              class="w-full rounded-xl border-amber-300 bg-white text-xs"></textarea>
                </div>

                <template x-if="errorMsg">
                    <div class="p-3.5 rounded-xl bg-red-50 border border-red-200 text-xs font-semibold text-red-700" x-text="errorMsg"></div>
                </template>

                <div class="flex justify-end gap-3 pt-2 border-t border-gray-100">
                    <button type="button" @click="modalOpen = false" :disabled="loading"
                            class="px-5 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold rounded-xl transition">
                        Cancelar
                    </button>
                    <button type="button" @click="generateSingleModule()" :disabled="loading"
                            class="px-6 py-2.5 bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 disabled:opacity-50 text-white text-xs font-black rounded-xl shadow-lg transition flex items-center gap-2">
                        <i class="fa-solid fa-spinner fa-spin" x-show="loading"></i>
                        <i class="fa-solid fa-wand-magic-sparkles" x-show="!loading"></i>
                        <span x-text="loading ? 'Diseñando Módulo con Gemini...' : 'Generar e Insertar Módulo'"></span>
                    </button>
                </div>
            </div>
        </div>

        <!-- =====================================================================
             MODAL 2: SELECTOR VISUAL DE ÍCONOS FONTAWESOME
             ===================================================================== -->
        <div x-show="iconPickerOpen" style="display: none;"
             @click.self.stop="iconPickerOpen = false"
             class="fixed inset-0 z-[70] bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div @click.stop
                 class="bg-white rounded-3xl max-w-2xl w-full p-6 shadow-2xl border border-gray-200 space-y-4">
                <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                    <div>
                        <h4 class="text-sm font-black uppercase text-gray-900">Elegir Ícono FontAwesome</h4>
                        <p class="text-xs text-gray-500">Haz clic en un ícono de la galería o escribe su clase manualmente.</p>
                    </div>
                    <button type="button" @click.stop="iconPickerOpen = false" class="text-gray-400 hover:text-gray-700">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>

                <div class="flex gap-2">
                    <input type="text" x-model="customIconInput" placeholder="Ej. fa-solid fa-dog"
                           class="flex-1 rounded-xl border-gray-300 text-xs font-mono">
                    <button type="button" @click.stop="applyPickedIcon(customIconInput)"
                            class="px-4 py-2 bg-indigo-600 text-white text-xs font-bold rounded-xl">
                        Usar este código
                    </button>
                </div>

                <div class="grid grid-cols-6 sm:grid-cols-8 gap-2 max-h-72 overflow-y-auto p-1">
                    <template x-for="icClass in iconCatalog" :key="icClass">
                        <button type="button" @click.stop="applyPickedIcon(icClass)"
                                class="p-3 rounded-xl border border-gray-200 hover:border-indigo-600 hover:bg-indigo-50 flex flex-col items-center gap-1.5 transition group">
                            <i :class="icClass" class="text-lg text-gray-700 group-hover:text-indigo-600"></i>
                            <span class="text-[9px] text-gray-400 truncate w-full text-center" x-text="icClass.replace('fa-solid fa-', '').replace('fa-brands fa-', '')"></span>
                        </button>
                    </template>
                </div>
            </div>
        </div>

        <!-- =====================================================================
             MODAL 3: SELECTOR DE BIBLIOTECA MULTIMEDIA
             ===================================================================== -->
        <div x-show="mediaPickerOpen" style="display: none;"
             @click.self.stop="mediaPickerOpen = false"
             class="fixed inset-0 z-[70] bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-2 sm:p-4">
            <div @click.stop
                 class="bg-white rounded-2xl sm:rounded-3xl max-w-4xl w-full h-[86dvh] sm:h-[78dvh] flex flex-col overflow-hidden shadow-2xl border border-gray-200">
                <div class="px-4 py-3 sm:px-6 sm:py-4 border-b border-gray-100 flex flex-wrap items-center justify-between gap-2 bg-gray-50 shrink-0">
                    <div>
                        <h4 class="text-xs sm:text-sm font-black uppercase tracking-wider text-gray-900">
                            <i class="fa-solid fa-photo-film text-indigo-600 mr-1.5"></i> Seleccionar de la Biblioteca
                        </h4>
                        <p x-show="mediaPickerType === 'image'" class="text-[11px] text-gray-500">
                            Al dar Listo podrás escribir en qué parte del módulo colocar cada imagen.
                        </p>
                        <p x-show="mediaPickerType === 'refine'" class="text-[11px] text-gray-500">
                            Marca una o varias imágenes para adjuntarlas al ajuste con IA y pulsa Listo.
                        </p>
                        <p x-show="mediaPickerType === 'refine_replace'" class="text-[11px] text-gray-500">
                            Elige la imagen que reemplazará a la seleccionada.
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <input type="text" x-model="mediaSearch" placeholder="Buscar..."
                               class="w-36 sm:w-44 px-3 py-1.5 bg-white border border-gray-200 rounded-xl text-xs focus:outline-none">
                        <button type="button" @click.stop="mediaPickerOpen = false"
                                class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl transition shrink-0">
                            Listo
                            <span x-show="mediaPickerType === 'image'" x-text="'(' + builder.images.length + ')'"></span>
                            <span x-show="mediaPickerType === 'refine'" x-text="'(' + currentRefineImagesCount() + ')'"></span>
                        </button>
                    </div>
                </div>

                <div class="flex-1 overflow-y-auto p-3 sm:p-6 bg-gray-50/40">
                    <template x-if="filteredMediaItems().length === 0">
                        <div class="h-full flex flex-col items-center justify-center text-gray-400 text-xs py-12">
                            <i class="fa-solid fa-images text-3xl mb-2 text-gray-300"></i>
                            <p>No hay archivos disponibles en la biblioteca.</p>
                        </div>
                    </template>

                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3 sm:gap-4 content-start items-start">
                        <template x-for="mItem in filteredMediaItems()" :key="mItem.url">
                            <button type="button"
                                    @click.stop="pickMediaItem(mItem.url)"
                                    :class="isMediaItemSelected(mItem.url) ? 'ring-4 ring-indigo-600 border-indigo-600' : 'border-gray-200 hover:border-indigo-500'"
                                    class="text-left cursor-pointer bg-white rounded-2xl border overflow-hidden shadow-sm transition relative flex flex-col w-full">
                                <div class="aspect-square w-full bg-gray-100 flex items-center justify-center overflow-hidden relative">
                                    <template x-if="mItem.is_image">
                                        <img :src="mItem.url" :alt="mItem.name" class="w-full h-full object-cover">
                                    </template>
                                    <template x-if="!mItem.is_image">
                                        <i class="fa-solid fa-film text-3xl text-indigo-600"></i>
                                    </template>
                                    <div x-show="isMediaItemSelected(mItem.url)"
                                         class="absolute top-2 right-2 w-6 h-6 rounded-full bg-indigo-600 text-white flex items-center justify-center text-xs shadow-md">
                                        <i class="fa-solid fa-check"></i>
                                    </div>
                                </div>
                                <div class="p-2 text-center border-t border-gray-50 w-full">
                                    <p class="text-[10px] text-gray-600 truncate font-semibold" x-text="mItem.name"></p>
                                </div>
                            </button>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if (! $__env->hasRenderedOnce('7025a6e7-41c3-4d33-ad6c-b6f385763876')): $__env->markAsRenderedOnce('7025a6e7-41c3-4d33-ad6c-b6f385763876'); ?>
    <script>
    function modularPageBuilder(defaultModel) {
        return {
            viewMode: 'modular',
            modules: [],
            cmInstance: null,
            modalOpen: false,
            loading: false,
            errorMsg: '',
            toastMsg: '',
            replaceIndex: null,

            newBuilderImgUrl: '',
            newBuilderVidUrl: '',

            mediaPickerOpen: false,
            mediaPickerType: 'image',
            mediaTargetIndex: null,
            mediaTargetSubIndex: null,
            mediaLibraryList: [],
            mediaSearch: '',

            iconPickerOpen: false,
            customIconInput: 'fa-solid fa-dog',
            iconTargetContext: null,

            iconCatalog: [
                'fa-solid fa-dog', 'fa-solid fa-cat', 'fa-solid fa-paw', 'fa-solid fa-bone',
                'fa-solid fa-shield-dog', 'fa-solid fa-scissors', 'fa-solid fa-bath', 'fa-solid fa-shower',
                'fa-solid fa-heart', 'fa-solid fa-medal', 'fa-solid fa-stethoscope', 'fa-solid fa-kit-medical',
                'fa-solid fa-briefcase', 'fa-solid fa-chart-line', 'fa-solid fa-scale-balanced', 'fa-solid fa-building',
                'fa-solid fa-shield-halved', 'fa-solid fa-bolt', 'fa-solid fa-wand-magic-sparkles', 'fa-solid fa-rocket',
                'fa-solid fa-check-double', 'fa-solid fa-award', 'fa-solid fa-headset', 'fa-solid fa-users',
                'fa-solid fa-utensils', 'fa-solid fa-burger', 'fa-solid fa-music', 'fa-solid fa-guitar',
                'fa-solid fa-tooth', 'fa-solid fa-dumbbell', 'fa-solid fa-house-chimney', 'fa-solid fa-key',
                'fa-solid fa-truck-fast', 'fa-solid fa-clock', 'fa-solid fa-star', 'fa-solid fa-thumbs-up'
            ],

            previewSingleModule(idx) {
                const list = this.modules.map((m, i) => ({
                    title: m.title || `Bloque #${i + 1}`,
                    html: m.html || ''
                }));
                window.dispatchEvent(new CustomEvent('open-module-preview', {
                    detail: {
                        scope: 'single',
                        index: idx,
                        items: list
                    }
                }));
            },

            previewAllModules() {
                const list = this.modules.map((m, i) => ({
                    title: m.title || `Bloque #${i + 1}`,
                    html: m.html || ''
                }));
                window.dispatchEvent(new CustomEvent('open-module-preview', {
                    detail: {
                        scope: 'all',
                        index: 0,
                        items: list
                    }
                }));
            },

            catalogGroups: [
                { key: 'hero', label: 'Hero', icon: 'fa-panorama' },
                { key: 'corporate_info', label: 'Informativo', icon: 'fa-building-shield' },
                { key: 'pricing', label: 'Precios', icon: 'fa-tags' },
                { key: 'services', label: 'Tarjetas / Serv.', icon: 'fa-briefcase' },
                { key: 'steps', label: 'Proceso', icon: 'fa-route' },
                { key: 'interactive_trust', label: 'FAQ / Reseñas', icon: 'fa-comments' },
                { key: 'contact', label: 'Contacto CRM', icon: 'fa-paper-plane' },
                { key: 'custom_free', label: 'Libre', icon: 'fa-wand-sparkles' }
            ],

            variantsByGroup: {
                hero: [
                    { key: 'hero_split', title: 'Hero Split (2 Columnas)', desc: 'Propuesta de valor y botones a la izquierda; visual a la derecha.' },
                    { key: 'hero_slider', title: 'Hero Slider / Carrusel', desc: 'Banner con múltiples diapositivas interactivas en Alpine.js.' },
                    { key: 'hero_video', title: 'Hero con Video de Fondo', desc: 'Video MP4 en bucle con overlay de contraste y titular.' },
                    { key: 'hero_editorial', title: 'Hero Tipográfico / Editorial', desc: 'Diseño centrado minimalista con badge y titular grande.' }
                ],
                corporate_info: [
                    { key: 'info_cards_duales', title: 'Tarjetas Institucionales', desc: 'Quiénes Somos junto con Misión, Visión y Valores.' },
                    { key: 'info_editorial_imagen', title: 'Diseño Editorial Asimétrico', desc: 'Narrativa corporativa a un lado y bloque visual al otro.' },
                    { key: 'info_bento_corporativo', title: 'Bento Grid Corporativo', desc: 'Mosaico moderno combinando tarjetas claras y oscuras.' }
                ],
                pricing: [
                    { key: 'pricing_columns', title: 'Columnas de Planes', desc: 'Tarjetas verticales comparativas con paquete destacado.' },
                    { key: 'pricing_switch', title: 'Tarjetas con Switch', desc: 'Alternador entre dos modalidades de contratación.' },
                    { key: 'pricing_menu_list', title: 'Catálogo de Tarifas', desc: 'Lista estructurada con precio y detalle.' }
                ],
                services: [
                    { key: 'services_circle_cards', title: 'Tarjetas Centradas con Círculo y Botón', desc: 'Ícono o foto circular centrada, título, descripción y botón (ej. Ver más).' },
                    { key: 'services_grid', title: 'Cuadrícula de Servicios (Grid)', desc: 'Tarjetas modernas con ícono o fotografía superior.' },
                    { key: 'services_tabs', title: 'Pestañas Interactivas', desc: 'Navegación por categorías con Alpine.js sin recargar.' }
                ],
                steps: [
                    { key: 'steps_timeline', title: 'Ruta Paso a Paso', desc: 'Bloques conectados (01, 02, 03...) explicando el proceso.' }
                ],
                interactive_trust: [
                    { key: 'faq_accordion', title: 'Acordeón FAQ (x-collapse)', desc: 'Desplegable interactivo en Alpine.js.' },
                    { key: 'social_proof', title: 'Prueba Social / Testimonios', desc: 'Reseñas con estrellas y cliente.' }
                ],
                contact: [
                    { key: 'contact_crm', title: 'Contacto CRM + Turnstile', desc: 'Canales reales a la izquierda y formulario conectado al CRM.' },
                    { key: 'cta_banner', title: 'Banner de Cierre', desc: 'Franja final con botones directos a WhatsApp.' }
                ],
                custom_free: [
                    { key: 'custom_free_block', title: 'Explicación Abierta', desc: 'Describe libremente el diseño y funcionalidad del bloque.' }
                ]
            },

            builder: {
                group: 'services',
                variant: 'services_circle_cards',
                model: defaultModel,
                images: [],
                videos: [],
                media_video_url: '',
                fields: {
                    page_context: 'home',
                    visual_style: 'icons',
                    headline: '',
                    badge: '',
                    subheadline: '',
                    cta_primary: '',
                    cta_secondary: '',
                    metrics: '',
                    pillars: ['Quiénes Somos / Historia', 'Misión y Visión'],
                    about_text: '',
                    mission_vision: '',
                    stats_values: '',
                    section_title: '',
                    section_subtitle: '',
                    button_text: 'Ver más',
                    notes: '',
                    free_description: '',
                    bg_preference: 'auto',
                    extra_notes: ''
                },
                pricingItems: [
                    { name: '', price: '', desc: '', cta: 'Solicitar', featured: false },
                    { name: '', price: '', desc: '', cta: 'Contratar', featured: true }
                ],
                genericItems: [
                    { title: '', desc: '', icon: 'fa-solid fa-star', image: '' },
                    { title: '', desc: '', icon: 'fa-solid fa-bolt', image: '' },
                    { title: '', desc: '', icon: 'fa-solid fa-shield-halved', image: '' }
                ]
            },

            init() {
                let rawInitial = '';
                try {
                    rawInitial = JSON.parse(this.$refs.initialPageContent.textContent || '""') || '';
                } catch (e) {
                    rawInitial = '';
                }
                this.$refs.rawTextarea.value = rawInitial;
                this.parseHtmlIntoModules(rawInitial);

                this.$nextTick(() => {
                    if (typeof CodeMirror !== 'undefined') {
                        this.cmInstance = CodeMirror.fromTextArea(this.$refs.rawTextarea, {
                            lineNumbers: true,
                            mode: 'htmlmixed',
                            theme: 'default',
                            tabSize: 4,
                            indentUnit: 4,
                            lineWrapping: true
                        });
                        window.editor = this.cmInstance;
                        this.cmInstance.on('change', () => {
                            this.$refs.rawTextarea.value = this.cmInstance.getValue();
                        });

                        const form = this.$refs.rawTextarea.form;
                        if (form) {
                            form.addEventListener('submit', () => {
                                if (this.viewMode === 'modular') {
                                    this.syncModulesToRaw();
                                } else if (this.cmInstance) {
                                    this.cmInstance.save();
                                }
                            });
                        }
                    }
                });
            },

            flashToast(msg) {
                this.toastMsg = msg;
                setTimeout(() => { this.toastMsg = ''; }, 5500);
            },

            nowTimeLabel() {
                try {
                    return new Date().toLocaleTimeString('es-MX', { hour: '2-digit', minute: '2-digit' });
                } catch (e) {
                    return '';
                }
            },

            makeUid(prefix) {
                return prefix + '_' + Date.now() + '_' + Math.random().toString(36).slice(2, 7);
            },

            switchMode(mode) {
                if (this.viewMode === mode) return;
                if (mode === 'raw') {
                    this.syncModulesToRaw();
                    this.viewMode = 'raw';
                    this.$nextTick(() => { if (this.cmInstance) this.cmInstance.refresh(); });
                } else {
                    const currentRaw = this.cmInstance ? this.cmInstance.getValue() : this.$refs.rawTextarea.value;
                    this.parseHtmlIntoModules(currentRaw);
                    this.viewMode = 'modular';
                }
            },

            parseHtmlIntoModules(html) {
                const clean = (html || '').trim();
                if (!clean) {
                    this.modules = [];
                    return;
                }

                // 1. Priorizar etiquetas explícitas <!-- [MODULO: {...}] --> ... <!-- [/MODULO] -->
                const modRegex = /<!--\s*\[MODULO:\s*(\{.*?\})\s*\]\s*-->([\s\S]*?)<!--\s*\[\/MODULO\]\s*-->/g;
                const found = [];
                let match;
                while ((match = modRegex.exec(clean)) !== null) {
                    let meta = {};
                    try { meta = JSON.parse(match[1]); } catch (e) {}
                    found.push(this.createModuleObject(
                        match[2].trim(),
                        meta.group || 'custom_free',
                        meta.variant || 'custom_free_block',
                        meta.title || 'Sección',
                        meta.bg || 'light'
                    ));
                }

                if (found.length > 0) {
                    this.modules = found;
                    return;
                }

                // 2. Fallback: separación consciente de <section> anidadas
                const sectionChunks = [];
                const tokenRx = /<!--[\s\S]*?-->|<section\b[^>]*>|<\/section\s*>/gi;
                let depth = 0;
                let start = -1;
                let tok;
                while ((tok = tokenRx.exec(clean)) !== null) {
                    const t = tok[0];
                    if (t.startsWith('<!--')) continue;
                    if (/^<section\b/i.test(t)) {
                        if (depth === 0) start = tok.index;
                        depth++;
                    } else if (/^<\/section/i.test(t) && depth > 0) {
                        depth--;
                        if (depth === 0 && start !== -1) {
                            sectionChunks.push(clean.slice(start, tok.index + t.length).trim());
                            start = -1;
                        }
                    }
                }

                if (sectionChunks.length > 0) {
                    this.modules = sectionChunks.map((secHtml, i) => {
                        const isDark = /bg-(slate-9|gray-9|zinc-9|brandDark|black)/.test(secHtml);
                        const hMatch = secHtml.match(/<h[1-3][^>]*>([\s\S]*?)<\/h[1-3]>/i);
                        const cleanTitle = hMatch
                            ? hMatch[1].replace(/<[^>]+>/g, '').replace(/\s+/g, ' ').trim().slice(0, 44)
                            : `Sección #${i + 1}`;
                        return this.createModuleObject(
                            secHtml,
                            i === 0 ? 'hero' : 'custom_free',
                            i === 0 ? 'hero_split' : 'custom_free_block',
                            cleanTitle || `Sección #${i + 1}`,
                            isDark ? 'dark' : 'light'
                        );
                    });
                } else {
                    this.modules = [
                        this.createModuleObject(clean, 'custom_free', 'custom_free_block', 'Contenido Principal', 'light')
                    ];
                }
            },

            createModuleObject(html, group, variant, title, bg) {
                return {
                    id: this.makeUid('mod'),
                    group: group || 'custom_free',
                    variant: variant || 'custom_free_block',
                    title: title || 'Sección',
                    bg: bg === 'dark' ? 'dark' : 'light',
                    html: (html || '').trim(),
                    history: [],
                    showHistory: false,
                    showCode: false,
                    showRefine: false,
                    showVisuals: false,
                    refineLabel: '',
                    refinePrompt: '',
                    refineModel: defaultModel,
                    refineImages: [],
                    refineShowDetectedImgs: false,
                    refineDetectedImages: [],
                    refineOpts: {
                        keepDesign: true,
                        keepColors: true,
                        keepAlpine: true,
                        keepForms: true
                    },
                    refining: false
                };
            },

            saveModuleSnapshot(idx, label) {
                const mod = this.modules[idx];
                if (!mod) return;
                if (!Array.isArray(mod.history)) mod.history = [];
                mod.history.unshift({
                    uid: this.makeUid('snap'),
                    label: label || 'Versión guardada',
                    at: this.nowTimeLabel(),
                    title: mod.title,
                    group: mod.group,
                    variant: mod.variant,
                    bg: mod.bg,
                    html: mod.html
                });
                if (mod.history.length > 10) mod.history.pop();
            },

            restoreModuleVersion(modIdx, histIdx) {
                const mod = this.modules[modIdx];
                if (!mod || !mod.history || !mod.history[histIdx]) return;

                const snap = mod.history[histIdx];
                const currentBackup = {
                    uid: this.makeUid('snap'),
                    label: 'Antes de restaurar',
                    at: this.nowTimeLabel(),
                    title: mod.title,
                    group: mod.group,
                    variant: mod.variant,
                    bg: mod.bg,
                    html: mod.html
                };

                mod.title = snap.title;
                mod.group = snap.group;
                mod.variant = snap.variant;
                mod.bg = snap.bg;
                mod.html = snap.html;

                mod.history.splice(histIdx, 1);
                mod.history.unshift(currentBackup);
                if (mod.history.length > 10) mod.history.pop();

                if (mod.showRefine) this.inspectRefineImages(modIdx);
                this.syncModulesToRaw();
                this.flashToast(`Módulo #${modIdx + 1} restaurado a "${snap.label}".`);
            },

            duplicateHistoryVersion(modIdx, histIdx) {
                const mod = this.modules[modIdx];
                if (!mod || !mod.history || !mod.history[histIdx]) return;
                const snap = mod.history[histIdx];
                const copy = this.createModuleObject(
                    snap.html,
                    snap.group,
                    snap.variant,
                    `${snap.title} (Versión anterior)`,
                    snap.bg
                );
                this.modules.splice(modIdx + 1, 0, copy);
                this.syncModulesToRaw();
                this.flashToast(`Versión anterior duplicada en Módulo #${modIdx + 2} para comparar diseños.`);
            },

            duplicateModule(idx) {
                const orig = this.modules[idx];
                if (!orig) return;
                const copy = this.createModuleObject(
                    orig.html,
                    orig.group,
                    orig.variant,
                    `${orig.title} (Copia)`,
                    orig.bg
                );
                this.modules.splice(idx + 1, 0, copy);
                this.syncModulesToRaw();
                this.flashToast(`Módulo #${idx + 1} duplicado en #${idx + 2}. Puedes editar la copia y comparar ambos diseños.`);
            },

            syncModulesToRaw() {
                const assembled = this.modules.map(m => {
                    const meta = JSON.stringify({
                        group: m.group,
                        variant: m.variant,
                        title: m.title,
                        bg: m.bg
                    });
                    return `<!-- [MODULO: ${meta}] -->\n${m.html.trim()}\n<!-- [/MODULO] -->`;
                }).join('\n\n');

                this.$refs.rawTextarea.value = assembled;
                if (this.cmInstance) {
                    this.cmInstance.setValue(assembled);
                }
            },

            applyExternalModuleHtml(detail) {
                if (!detail || detail.sourceKey !== 'modular') return;
                const idx = detail.index;
                if (typeof idx !== 'number' || !this.modules[idx]) return;

                this.saveModuleSnapshot(idx, 'Antes de Prompt de Ajuste');
                this.modules[idx].html = (detail.cleanHtml || detail.html || '').trim();
                if (this.modules[idx].showRefine) this.inspectRefineImages(idx);
                this.syncModulesToRaw();
                this.flashToast(`Módulo #${idx + 1} actualizado (versión previa guardada en Historial). Recuerda guardar la página.`);
            },

            toggleVisualInspector(idx) {
                this.modules[idx].showVisuals = !this.modules[idx].showVisuals;
            },

            toggleRefinePanel(idx) {
                const mod = this.modules[idx];
                mod.showRefine = !mod.showRefine;
                if (mod.showRefine) {
                    this.inspectRefineImages(idx);
                }
            },

            inspectRefineImages(idx) {
                const mod = this.modules[idx];
                if (!mod) return;
                const detected = [];
                try {
                    const doc = new DOMParser().parseFromString(mod.html || '', 'text/html');
                    Array.from(doc.querySelectorAll('img')).forEach((el, i) => {
                        const src = (el.getAttribute('src') || '').trim();
                        if (!src) return;
                        detected.push({
                            uid: this.makeUid('rimg_' + i),
                            pos: i + 1,
                            src,
                            alt: (el.getAttribute('alt') || '').trim(),
                            action: 'keep',
                            newUrl: ''
                        });
                    });
                } catch (e) {}
                mod.refineDetectedImages = detected;
            },

            appendRefineChip(idx, snippet) {
                const mod = this.modules[idx];
                if (!mod) return;
                const current = (mod.refinePrompt || '').trim();
                mod.refinePrompt = current ? `${current}\n- ${snippet}` : `- ${snippet}`;
            },

            composeRefineInstruction(mod) {
                if (!mod) return '';
                const parts = [];
                const label = (mod.refineLabel || '').trim();
                if (label) parts.push(`TIPO DE MÓDULO: ${label}.`);

                const userTxt = (mod.refinePrompt || '').trim();
                if (userTxt) parts.push(userTxt);

                const imgs = Array.isArray(mod.refineDetectedImages) ? mod.refineDetectedImages : [];
                const reps = imgs.filter(i => i.action === 'replace' && (i.newUrl || '').trim());
                const dels = imgs.filter(i => i.action === 'delete');

                if (reps.length > 0) {
                    parts.push('CAMBIAR IMÁGENES: ' + reps.map(i => `#${i.pos} "${i.src}" -> "${i.newUrl.trim()}"`).join(' | '));
                }
                if (dels.length > 0) {
                    parts.push('ELIMINAR IMÁGENES (reajusta grid-cols sin dejar huecos): ' + dels.map(i => `#${i.pos} "${i.src}"`).join(' | '));
                }

                const opts = mod.refineOpts || {};
                const rules = [];
                if (opts.keepDesign) rules.push('mantén clases Tailwind, espaciados, bordes y estructura no mencionados');
                if (opts.keepColors) rules.push('mantén paleta/alto contraste WCAG');
                if (opts.keepAlpine) rules.push('conserva Alpine.js y plugins (x-collapse, x-trap, x-intersect, x-mask) + style="display:none"');
                if (opts.keepForms && (mod.html.includes('<form') || mod.html.includes('sendWhatsAppMessage'))) {
                    rules.push('preserva id del form, @submit.prevent="sendWhatsAppMessage($event)", honeypot website, names y cf-turnstile');
                }
                if (rules.length > 0) {
                    parts.push('REGLAS: ' + rules.join('; ') + '.');
                }

                return parts.join('\n').trim();
            },

            extractIconsFromModule(html) {
                const results = [];
                const regex = /<i\s+[^>]*class=["']([^"']*fa-[^"']*)["'][^>]*><\/i>/gi;
                let m;
                while ((m = regex.exec(html || '')) !== null) {
                    const fullClass = m[1].trim();
                    const shortMatch = fullClass.match(/fa-([a-z0-9-]+)(?!.*fa-)/i);
                    results.push({
                        fullTag: m[0],
                        fullClass,
                        shortName: shortMatch ? shortMatch[0] : fullClass
                    });
                }
                return results;
            },

            openQuickIconSwapper(modIdx, iconIdx, currentClass) {
                this.iconTargetContext = { mode: 'module_swap', modIdx, iconIdx };
                this.customIconInput = currentClass;
                this.iconPickerOpen = true;
            },

            openBuilderRowIconPicker(rowIdx) {
                this.iconTargetContext = { mode: 'builder_row', rowIdx };
                this.customIconInput = this.builder.genericItems[rowIdx].icon || 'fa-solid fa-star';
                this.iconPickerOpen = true;
            },

            applyPickedIcon(newIconClass) {
                if (!this.iconTargetContext) return;

                if (this.iconTargetContext.mode === 'builder_row') {
                    this.builder.genericItems[this.iconTargetContext.rowIdx].icon = newIconClass;
                } else if (this.iconTargetContext.mode === 'module_swap') {
                    const { modIdx, iconIdx } = this.iconTargetContext;
                    this.saveModuleSnapshot(modIdx, 'Antes de cambiar ícono');
                    let count = 0;
                    this.modules[modIdx].html = this.modules[modIdx].html.replace(
                        /<i\s+([^>]*?)class=["']([^"']*fa-[^"']*)["']([^>]*?)><\/i>/gi,
                        (fullMatch, before, oldClasses, after) => {
                            if (count === iconIdx) {
                                count++;
                                const nonFaClasses = oldClasses.split(/\s+/).filter(c => !c.startsWith('fa')).join(' ');
                                const merged = (newIconClass + ' ' + nonFaClasses).trim();
                                return `<i ${before}class="${merged}"${after}></i>`;
                            }
                            count++;
                            return fullMatch;
                        }
                    );
                    this.syncModulesToRaw();
                }

                this.iconPickerOpen = false;
            },

            openQuickIconToImageSwapper(modIdx, iconIdx) {
                this.openMediaPicker('swap_icon_to_img', modIdx, iconIdx);
            },

            async refineExistingModule(idx) {
                const mod = this.modules[idx];
                const imgs = Array.isArray(mod.refineDetectedImages) ? mod.refineDetectedImages : [];
                const hasImgOps = imgs.some(i => (i.action === 'replace' && (i.newUrl || '').trim()) || i.action === 'delete');
                const hasNewImgs = (mod.refineImages || []).length > 0;

                if ((!mod.refinePrompt || !mod.refinePrompt.trim()) && !hasImgOps && !hasNewImgs) {
                    alert('Describe qué cambio deseas aplicar o marca imágenes para cambiar/eliminar.');
                    return;
                }

                const composedInstruction = this.composeRefineInstruction(mod);
                if (composedInstruction.length > 1500) {
                    alert('La instrucción compuesta supera los 1,500 caracteres permitidos actualmente en el servidor. Resume un poco el texto o usa "Usar Prompt externo".');
                    return;
                }

                const attachedImages = [...(mod.refineImages || [])];
                imgs.forEach(i => {
                    if (i.action === 'replace' && (i.newUrl || '').trim() && !attachedImages.includes(i.newUrl.trim())) {
                        attachedImages.push(i.newUrl.trim());
                    }
                });

                mod.refining = true;
                try {
                    const res = await fetch("<?php echo e(route('admin.ai.refine-module')); ?>", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '<?php echo e(csrf_token()); ?>',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            current_html: mod.html,
                            instruction: composedInstruction,
                            model: mod.refineModel || this.builder.model,
                            selected_images: attachedImages
                        })
                    });

                    const json = await res.json();
                    if (!res.ok || json.status === 'error') {
                        if (res.status === 402 || json.wallet_empty) {
                            alert((json.message || 'Saldo de IA insuficiente.') + '\n\nPuedes usar el botón "Prompt de Ajuste" para copiar el prompt hacia tu IA externa.');
                        } else {
                            alert(json.message || 'No se pudo ajustar el módulo.');
                        }
                        return;
                    }

                    this.saveModuleSnapshot(idx, 'Antes de Ajuste con IA');
                    mod.html = json.data.html;
                    mod.refinePrompt = '';
                    mod.refineImages = [];
                    mod.showRefine = false;
                    this.inspectRefineImages(idx);
                    this.syncModulesToRaw();
                    this.flashToast(`Módulo #${idx + 1} ajustado con IA (versión anterior guardada en Historial).`);
                } catch (e) {
                    alert('Error de conexión al ajustar el módulo.');
                } finally {
                    mod.refining = false;
                }
            },

            loadFullHtmlFromEvent(html) {
                this.parseHtmlIntoModules(html);
                this.syncModulesToRaw();
            },

            moveModule(index, delta) {
                const newIndex = index + delta;
                if (newIndex < 0 || newIndex >= this.modules.length) return;
                const temp = this.modules[index];
                this.modules.splice(index, 1);
                this.modules.splice(newIndex, 0, temp);
                this.syncModulesToRaw();
            },

            removeModule(index) {
                if (!confirm('¿Eliminar este módulo de la página?')) return;
                this.modules.splice(index, 1);
                this.syncModulesToRaw();
            },

            addEmptyManualBlock() {
                const newMod = this.createModuleObject(
                    '<section class="py-16 bg-white">\n    <div class="max-w-7xl mx-auto px-4">\n        <!-- Tu código aquí -->\n    </div>\n</section>',
                    'custom_free',
                    'custom_free_block',
                    'Bloque HTML Personalizado',
                    'light'
                );
                newMod.showCode = true;
                this.modules.push(newMod);
                this.syncModulesToRaw();
            },

            selectGroup(groupKey) {
                this.builder.group = groupKey;
                const variants = this.variantsByGroup[groupKey] || [];
                if (variants.length > 0) {
                    this.builder.variant = variants[0].key;
                }
            },

            currentGroupVariants() {
                return this.variantsByGroup[this.builder.group] || [];
            },

            getVariantLabel(variantKey) {
                for (const grp in this.variantsByGroup) {
                    const found = this.variantsByGroup[grp].find(v => v.key === variantKey);
                    if (found) return found.title;
                }
                return 'HTML / Personalizado';
            },

            addPricingItem() {
                this.builder.pricingItems.push({ name: '', price: '', desc: '', cta: 'Contratar', featured: false });
            },

            addBuilderImage() {
                const url = (this.newBuilderImgUrl || '').trim();
                if (!url) return;
                if (!this.builder.images.some(i => i.url === url)) {
                    this.builder.images.push({ _uid: this.makeUid('bimg'), url, note: '' });
                }
                this.newBuilderImgUrl = '';
            },

            addBuilderVideo() {
                const url = (this.newBuilderVidUrl || '').trim();
                if (!url) return;
                this.builder.videos.push({ _uid: this.makeUid('bvid'), url, title: '' });
                this.newBuilderVidUrl = '';
            },

            openAddModal(replaceIdx = null) {
                this.replaceIndex = replaceIdx;
                this.errorMsg = '';
                if (replaceIdx === null && this.builder.group === 'custom_free') {
                    this.selectGroup('services');
                }
                this.modalOpen = true;
            },

            openFreeModal() {
                this.replaceIndex = null;
                this.errorMsg = '';
                this.selectGroup('custom_free');
                this.modalOpen = true;
            },

            currentRefineImagesCount() {
                if (this.mediaTargetIndex === null || !this.modules[this.mediaTargetIndex]) return 0;
                return (this.modules[this.mediaTargetIndex].refineImages || []).length;
            },

            isMediaItemSelected(url) {
                if (this.mediaPickerType === 'image') {
                    return this.builder.images.some(i => i.url === url);
                }
                if (this.mediaPickerType === 'refine' && this.mediaTargetIndex !== null && this.modules[this.mediaTargetIndex]) {
                    return (this.modules[this.mediaTargetIndex].refineImages || []).includes(url);
                }
                return false;
            },

            async openMediaPicker(type, targetIdx = null, subIdx = null) {
                this.mediaPickerType = type;
                this.mediaTargetIndex = targetIdx;
                this.mediaTargetSubIndex = subIdx;
                this.mediaSearch = '';
                this.mediaPickerOpen = true;

                if (this.mediaLibraryList.length === 0) {
                    try {
                        const res = await fetch("<?php echo e(route('admin.media.api')); ?>");
                        const data = await res.json();
                        this.mediaLibraryList = Array.isArray(data) ? data : [];
                    } catch (e) {
                        console.error('Error cargando multimedia:', e);
                    }
                }
            },

            filteredMediaItems() {
                const q = (this.mediaSearch || '').trim().toLowerCase();
                let list = this.mediaPickerType === 'video'
                    ? this.mediaLibraryList.filter(i => !i.is_image || /\.(mp4|webm|mov)$/i.test(i.url))
                    : this.mediaLibraryList.filter(i => i.is_image);
                if (q) {
                    list = list.filter(i => (i.name || '').toLowerCase().includes(q) || (i.url || '').toLowerCase().includes(q));
                }
                return list;
            },

            pickMediaItem(url) {
                if (this.mediaPickerType === 'video') {
                    this.builder.media_video_url = url;
                    this.mediaPickerOpen = false;
                } else if (this.mediaPickerType === 'row_image' && this.mediaTargetIndex !== null) {
                    this.builder.genericItems[this.mediaTargetIndex].image = url;
                    this.builder.fields.visual_style = 'images';
                    this.mediaPickerOpen = false;
                } else if (this.mediaPickerType === 'refine_replace' && this.mediaTargetIndex !== null && this.mediaTargetSubIndex !== null) {
                    const mod = this.modules[this.mediaTargetIndex];
                    if (mod && mod.refineDetectedImages && mod.refineDetectedImages[this.mediaTargetSubIndex]) {
                        mod.refineDetectedImages[this.mediaTargetSubIndex].newUrl = url;
                        mod.refineDetectedImages[this.mediaTargetSubIndex].action = 'replace';
                    }
                    this.mediaPickerOpen = false;
                } else if (this.mediaPickerType === 'refine' && this.mediaTargetIndex !== null) {
                    const mod = this.modules[this.mediaTargetIndex];
                    if (!mod.refineImages) mod.refineImages = [];
                    const existIdx = mod.refineImages.indexOf(url);
                    if (existIdx > -1) {
                        mod.refineImages.splice(existIdx, 1);
                    } else {
                        mod.refineImages.push(url);
                    }
                } else if (this.mediaPickerType === 'raw_insert') {
                    if (this.cmInstance) {
                        this.cmInstance.replaceSelection(url);
                        this.cmInstance.focus();
                    }
                    this.mediaPickerOpen = false;
                } else if (this.mediaPickerType === 'swap_icon_to_img' && this.mediaTargetIndex !== null) {
                    const modIdx = this.mediaTargetIndex;
                    const iconIdx = this.mediaTargetSubIndex;
                    this.saveModuleSnapshot(modIdx, 'Antes de cambiar ícono por foto');
                    let count = 0;
                    this.modules[modIdx].html = this.modules[modIdx].html.replace(
                        /<i\s+[^>]*class=["'][^"']*fa-[^"']*["'][^>]*><\/i>/gi,
                        (fullMatch) => {
                            if (count === iconIdx) {
                                count++;
                                return `<img src="${url}" alt="Imagen de sección" class="w-16 h-16 rounded-full object-cover shadow-sm">`;
                            }
                            count++;
                            return fullMatch;
                        }
                    );
                    this.syncModulesToRaw();
                    this.mediaPickerOpen = false;
                } else {
                    const idx = this.builder.images.findIndex(i => i.url === url);
                    if (idx > -1) {
                        this.builder.images.splice(idx, 1);
                    } else {
                        this.builder.images.push({ _uid: this.makeUid('bimg'), url, note: '' });
                    }
                }
            },

            formatRawEditor() {
                if (this.cmInstance && typeof html_beautify === 'function') {
                    const formatted = html_beautify(this.cmInstance.getValue(), {
                        indent_size: 4,
                        indent_char: ' ',
                        max_preserve_newlines: 2,
                        preserve_newlines: true,
                        unformatted: ['script', 'style', 'code', 'span', 'a', 'textarea'],
                        wrap_line_length: 0
                    });
                    const cursor = this.cmInstance.getCursor();
                    this.cmInstance.setValue(formatted);
                    this.cmInstance.setCursor(cursor);
                    return;
                }
                window.dispatchEvent(new CustomEvent('format-code-page'));
            },

            async generateSingleModule() {
                if (this.builder.group === 'custom_free' && !(this.builder.fields.free_description || '').trim()) {
                    this.errorMsg = 'Describe con tus palabras qué módulo deseas generar.';
                    return;
                }

                this.loading = true;
                this.errorMsg = '';

                const pageTitleEl = document.querySelector('[name="title"]');
                const pageTitle = pageTitleEl && pageTitleEl.value ? pageTitleEl.value : 'Página Web';

                let prevBg = null;
                if (this.replaceIndex !== null && this.replaceIndex > 0) {
                    prevBg = this.modules[this.replaceIndex - 1].bg;
                } else if (this.replaceIndex === null && this.modules.length > 0) {
                    prevBg = this.modules[this.modules.length - 1].bg;
                }

                let itemsPayload = [];
                if (this.builder.group === 'pricing') {
                    itemsPayload = this.builder.pricingItems.filter(i => i.name.trim() !== '');
                } else if (['services', 'steps', 'interactive_trust'].includes(this.builder.group)) {
                    itemsPayload = this.builder.genericItems.filter(i => i.title.trim() !== '');
                }

                const cleanImages = this.builder.images
                    .filter(i => (i.url || '').trim() !== '')
                    .map(i => ({ url: i.url.trim(), note: (i.note || '').trim() }));

                const cleanVideos = this.builder.videos
                    .filter(v => (v.url || '').trim() !== '')
                    .map(v => ({ url: v.url.trim(), title: (v.title || '').trim() }));

                try {
                    const res = await fetch("<?php echo e(route('admin.ai.generate-module')); ?>", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '<?php echo e(csrf_token()); ?>',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            group: this.builder.group,
                            variant: this.builder.variant,
                            model: this.builder.model,
                            page_title: pageTitle,
                            previous_bg: prevBg,
                            selected_images: cleanImages.map(i => i.url),
                            selected_images_meta: cleanImages,
                            selected_videos: cleanVideos,
                            media_video_url: this.builder.media_video_url,
                            fields: this.builder.fields,
                            items: itemsPayload
                        })
                    });

                    const json = await res.json();
                    if (!res.ok || json.status === 'error') {
                        if (res.status === 402 || json.wallet_empty) {
                            this.errorMsg = (json.message || 'Saldo de IA insuficiente.') + ' Puedes usar "Prompt Módulo" o "Prompt de Ajuste" para continuar con una IA externa.';
                        } else {
                            this.errorMsg = json.message || 'No se pudo generar el módulo.';
                        }
                        return;
                    }

                    const d = json.data;
                    const newMod = this.createModuleObject(
                        d.html,
                        d.group,
                        d.variant,
                        d.module_title || this.getVariantLabel(d.variant),
                        d.bg_tone === 'dark' ? 'dark' : 'light'
                    );

                    if (this.replaceIndex !== null && this.modules[this.replaceIndex]) {
                        this.saveModuleSnapshot(this.replaceIndex, 'Antes de Nuevo Diseño');
                        newMod.history = this.modules[this.replaceIndex].history || [];
                        this.modules.splice(this.replaceIndex, 1, newMod);
                        this.flashToast(`Módulo #${this.replaceIndex + 1} reemplazado (versión anterior guardada en Historial).`);
                    } else {
                        this.modules.push(newMod);
                        this.flashToast(`Nuevo módulo agregado en #${this.modules.length}.`);
                    }

                    this.syncModulesToRaw();
                    this.builder.images = [];
                    this.builder.videos = [];
                    this.builder.fields.extra_notes = '';
                    this.builder.fields.free_description = '';
                    this.modalOpen = false;
                } catch (e) {
                    this.errorMsg = 'Error de conexión con el servidor al generar el módulo.';
                } finally {
                    this.loading = false;
                }
            }
        };
    }
    </script>
    <?php endif; ?>
<?php endif; ?>


<?php echo $__env->make('admin.partials.module-refine-prompt-modal', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php echo $__env->make('admin.partials.module-live-preview-modal', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\nexus-web\resources\views/admin/partials/modular-page-builder.blade.php ENDPATH**/ ?>