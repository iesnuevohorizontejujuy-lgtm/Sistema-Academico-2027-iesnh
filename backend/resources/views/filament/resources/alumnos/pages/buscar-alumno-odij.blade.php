<x-filament-panels::page>
    <style>
        .odij-page { --odij-border: #e5eaf0; --odij-muted: #64748b; --odij-text: #172b3e; --odij-surface: #fff; --odij-soft: #f6f9fc; --odij-accent: #036b9f; display: grid; gap: 1.5rem; }
        .dark .odij-page { --odij-border: rgb(255 255 255 / 10%); --odij-muted: #a8b5c5; --odij-text: #edf3f9; --odij-surface: var(--gray-900); --odij-soft: var(--gray-800); --odij-accent: #7dd3fc; }
        .odij-card { background: var(--odij-surface); border: 1px solid #dce3eb; border-radius: 1rem; box-shadow: 0 5px 18px rgb(15 23 42 / 9%), 0 1px 4px rgb(15 23 42 / 5%); overflow: hidden; }
        .dark .odij-card { border-color: var(--odij-border); box-shadow: none; }
        .odij-search { padding: 1.5rem; }
        .odij-intro { display: flex; align-items: flex-start; gap: 1rem; }
        .odij-icon { display: grid; place-items: center; flex: 0 0 2.75rem; width: 2.75rem; height: 2.75rem; border-radius: .8rem; background: #eaf6fc; color: #036b9f; }
        .dark .odij-icon { background: #143d55; color: #7dd3fc; }
        .odij-icon svg { width: 1.3rem; height: 1.3rem; }
        .odij-title { color: var(--odij-text); font-size: 1rem; font-weight: 700; line-height: 1.4; }
        .odij-description { color: var(--odij-muted); font-size: .875rem; line-height: 1.55; margin-top: .3rem; }
        .odij-form { margin-top: 1.4rem; }
        .odij-input { width: 100%; max-width: 38rem; min-width: 0; }
        .odij-search-controls { display: flex; align-items: stretch; gap: .6rem; }
        .odij-search-field { display: flex; flex: 1; min-width: 0; overflow: hidden; min-height: 2.8rem; border: 1px solid var(--odij-border); border-radius: 999px; background: var(--odij-surface); }
        .odij-search-field:focus-within { border-color: var(--odij-accent); box-shadow: 0 0 0 2px color-mix(in srgb, var(--odij-accent) 20%, transparent); }
        .odij-search-field input { flex: 1; min-width: 0; padding: .7rem 1rem; border: 0; outline: 0; background: transparent; color: var(--odij-text); font-size: .9rem; box-shadow: none; }
        .odij-search-field input:focus { outline: none; box-shadow: none; }
        .odij-search-field input::placeholder { color: var(--odij-muted); }
        .odij-search-button { display: grid; flex: 0 0 3.5rem; place-items: center; border: 0; border-left: 1px solid var(--odij-border); background: var(--odij-soft); color: var(--odij-text); cursor: pointer; }
        .odij-search-button:hover { color: var(--odij-accent); }
        .odij-search-button:disabled { cursor: wait; opacity: .6; }
        .odij-search-button svg { width: 1.3rem; height: 1.3rem; }
        .odij-mic { display: grid; flex: 0 0 2.8rem; place-items: center; border: 1px solid var(--odij-border); border-radius: 999px; background: var(--odij-soft); color: var(--odij-muted); cursor: pointer; }
        .odij-mic:hover, .odij-mic.listening { color: var(--odij-accent); }
        .odij-mic svg { width: 1.2rem; height: 1.2rem; }
        .odij-hint { margin-top: .8rem; color: var(--odij-muted); font-size: .8125rem; }
        .odij-results-heading { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 1.3rem 1.5rem; border-bottom: 1px solid var(--odij-border); }
        .odij-count { flex-shrink: 0; padding: .35rem .7rem; border-radius: 999px; background: var(--odij-soft); color: var(--odij-muted); font-size: .75rem; font-weight: 600; }
        .odij-table-wrap { overflow-x: auto; }
        .odij-table { width: 100%; min-width: 650px; border-collapse: collapse; text-align: left; font-size: .875rem; }
        .odij-table th { padding: .8rem 1.5rem; background: var(--odij-soft); color: var(--odij-muted); font-size: .7rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; }
        .odij-table td { padding: 1.1rem 1.5rem; color: var(--odij-text); vertical-align: top; border-top: 1px solid var(--odij-border); }
        .odij-name { font-weight: 650; }
        .odij-dni, .odij-detail { display: block; color: var(--odij-muted); font-size: .8rem; line-height: 1.5; margin-top: .25rem; }
        .odij-enrollment + .odij-enrollment { margin-top: .65rem; }
        .odij-status { display: inline-flex; align-items: center; gap: .4rem; color: var(--odij-muted); font-size: .8rem; white-space: nowrap; }
        .odij-status::before { content: ''; width: .45rem; height: .45rem; border-radius: 50%; background: #94a3b8; }
        .odij-status.registered { color: #15803d; }
        .dark .odij-status.registered { color: #86efac; }
        .odij-status.registered::before { background: #22c55e; }
        .odij-link { display: block; margin-top: .45rem; color: var(--odij-accent); font-size: .8rem; font-weight: 600; }
        .odij-link:hover { text-decoration: underline; }
        .odij-pagination { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 1rem 1.5rem; border-top: 1px solid var(--odij-border); }
        .odij-pagination-actions { display: flex; align-items: center; gap: .6rem; }
        .odij-empty { padding: 2.5rem 1.5rem; text-align: center; }
        .odij-empty .odij-icon { margin: 0 auto .9rem; }
        .odij-error { padding: 1.25rem 1.5rem; color: #b42318; font-size: .875rem; }
        .dark .odij-error { color: #fda4af; }
        .odij-loading { color: var(--odij-accent); font-size: .8125rem; margin-top: .75rem; }
        @media (max-width: 640px) {
            .odij-search { padding: 1.15rem; }
            .odij-results-heading, .odij-pagination { align-items: flex-start; flex-direction: column; }
        }
    </style>

    <div class="odij-page">
        <section class="odij-card odij-search" aria-labelledby="odij-search-title">
            <div class="odij-intro">
                <div class="odij-icon" aria-hidden="true">
                    <x-filament::icon icon="heroicon-o-magnifying-glass" />
                </div>
                <div>
                    <h2 id="odij-search-title" class="odij-title">Buscar en ODIJ</h2>
                    <p class="odij-description">Consultá alumnos por nombre, DNI u otro término de búsqueda.</p>
                </div>
            </div>

            <form wire:submit="buscar" class="odij-form" x-data="{
                recognition: null,
                listening: false,
                voiceMessage: '',
                toggleVoice() {
                    if (this.listening && this.recognition) {
                        this.recognition.stop();
                        return;
                    }

                    const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
                    if (!SpeechRecognition) {
                        this.voiceMessage = 'Tu navegador no admite la búsqueda por voz.';
                        return;
                    }

                    this.voiceMessage = '';
                    this.recognition = new SpeechRecognition();
                    this.recognition.lang = 'es-AR';
                    this.recognition.interimResults = false;
                    this.recognition.maxAlternatives = 1;
                    this.recognition.onstart = () => { this.listening = true; };
                    this.recognition.onresult = (event) => {
                        const input = this.$refs.searchInput;
                        input.value = event.results[0][0].transcript.trim();
                        input.dispatchEvent(new Event('input', { bubbles: true }));
                        this.voiceMessage = 'Texto reconocido. Revisalo y presioná la lupa para buscar.';
                    };
                    this.recognition.onerror = (event) => {
                        if (event.error === 'not-allowed' || event.error === 'service-not-allowed') {
                            this.voiceMessage = 'No se pudo acceder al micrófono. Revisá los permisos del navegador.';
                        } else if (event.error === 'no-speech') {
                            this.voiceMessage = 'No se detectó voz. Intentá nuevamente.';
                        } else if (event.error !== 'aborted') {
                            this.voiceMessage = 'No se pudo reconocer la voz. Intentá nuevamente o escribí tu búsqueda.';
                        }
                    };
                    this.recognition.onend = () => { this.listening = false; };
                    try {
                        this.recognition.start();
                    } catch (error) {
                        this.voiceMessage = 'No se pudo iniciar el micrófono. Intentá nuevamente.';
                    }
                },
                destroy() {
                    if (this.recognition && this.listening) this.recognition.abort();
                }
            }">
                <div class="odij-input">
                    <label for="termino-odij" class="sr-only">Búsqueda general</label>
                    <div class="odij-search-controls">
                        <div class="odij-search-field">
                            <input id="termino-odij" x-ref="searchInput" wire:model="termino" type="search" placeholder="Buscar por nombre o DNI" />
                            <button class="odij-search-button" type="submit" aria-label="Buscar alumnos" wire:loading.attr="disabled" wire:target="buscar,cambiarPagina">
                                <x-filament::icon icon="heroicon-o-magnifying-glass" />
                            </button>
                        </div>
                        <button class="odij-mic" :class="{ 'listening': listening }" type="button" @click="toggleVoice()" :aria-label="listening ? 'Detener dictado' : 'Dictar búsqueda'" :aria-pressed="listening.toString()" :title="listening ? 'Detener dictado' : 'Dictar búsqueda'">
                            <x-filament::icon icon="heroicon-o-microphone" />
                        </button>
                    </div>
                    @error('termino') <p class="mt-2 text-sm text-danger-600" role="alert">{{ $message }}</p> @enderror
                    <p class="odij-hint" x-cloak x-show="listening || voiceMessage" x-text="listening ? 'Escuchando… hablá cerca del micrófono.' : voiceMessage" role="status" aria-live="polite"></p>
                </div>
            </form>
            <p class="odij-hint">La búsqueda es solo de consulta; no importa ni modifica alumnos.</p>
            <p wire:loading wire:target="buscar,cambiarPagina" class="odij-loading" role="status">Consultando ODIJ...</p>
        </section>

        @if ($consultado)
            <section class="odij-card" aria-labelledby="odij-results-title">
                <div class="odij-results-heading">
                    <div>
                        <h2 id="odij-results-title" class="odij-title">{{ $terminoBuscado === '' ? 'Alumnos de ODIJ' : 'Resultados de la búsqueda' }}</h2>
                        <p class="odij-description">{{ $terminoBuscado === '' ? 'Listado de alumnos de ODIJ' : 'Consulta para «'.$terminoBuscado.'»' }}</p>
                        @if (! $errorConsulta && $terminoConsultaOdij !== $terminoBuscado)
                            <p class="odij-description">No hubo coincidencias con el texto completo. Mostramos los resultados para «{{ $terminoConsultaOdij }}».</p>
                        @endif
                    </div>
                    @if (! $errorConsulta && $total !== null)
                        <span class="odij-count">{{ $total }} {{ $total === 1 ? 'resultado' : 'resultados' }}</span>
                    @endif
                </div>

                @if ($errorConsulta)
                    <p role="alert" class="odij-error">{{ $errorConsulta }}</p>
                @elseif (count($resultados) === 0)
                    <div class="odij-empty">
                        <div class="odij-icon" aria-hidden="true"><x-filament::icon icon="heroicon-o-user-group" /></div>
                        <p class="odij-title">No encontramos alumnos</p>
                        <p class="odij-description">{{ $terminoBuscado === '' ? 'ODIJ no devolvió alumnos para mostrar.' : 'Probá con otro nombre, DNI o término de búsqueda.' }}</p>
                    </div>
                @else
                    <div class="odij-table-wrap">
                        <table class="odij-table">
                            <thead>
                                <tr>
                                    <th scope="col">Alumno</th>
                                    <th scope="col">Inscripciones en ODIJ</th>
                                    <th scope="col">Estado en el SGA</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($resultados as $alumno)
                                    <tr>
                                        <td>
                                            <span class="odij-name">{{ $alumno['nombre'] ?: 'Sin nombre' }}</span>
                                            <span class="odij-dni">DNI {{ $alumno['dni'] ?: 'sin informar' }}</span>
                                        </td>
                                        <td>
                                            @forelse ($alumno['inscripciones'] as $inscripcion)
                                                <div class="odij-enrollment">
                                                    <span>{{ $inscripcion['carrera'] ?: 'Carrera sin informar' }}</span>
                                                    <span class="odij-detail">{{ $inscripcion['curso'] ?: 'Curso sin informar' }} · {{ $inscripcion['periodo'] ?: 'Sin período' }}</span>
                                                </div>
                                            @empty
                                                <span class="odij-detail">Sin inscripciones informadas</span>
                                            @endforelse
                                        </td>
                                        <td>
                                            @if ($alumno['alumno_id'])
                                                <span class="odij-status registered">Registrado</span>
                                                <a class="odij-link" href="{{ \App\Filament\Resources\Alumnos\AlumnoResource::getUrl('edit', ['record' => $alumno['alumno_id']]) }}">Ver ficha →</a>
                                            @else
                                                <span class="odij-status">No registrado</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="odij-pagination">
                        <span class="odij-detail">Página {{ $pagina }} de {{ $ultimaPagina }}</span>
                        <div class="odij-pagination-actions">
                            <x-filament::button color="gray" size="sm" wire:click="cambiarPagina({{ $pagina - 1 }})" :disabled="$pagina <= 1" wire:loading.attr="disabled" wire:target="buscar,cambiarPagina">Anterior</x-filament::button>
                            <x-filament::button color="gray" size="sm" wire:click="cambiarPagina({{ $pagina + 1 }})" :disabled="$pagina >= $ultimaPagina" wire:loading.attr="disabled" wire:target="buscar,cambiarPagina">Siguiente</x-filament::button>
                        </div>
                    </div>
                @endif
            </section>
        @endif
    </div>
</x-filament-panels::page>
