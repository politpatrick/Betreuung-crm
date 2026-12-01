/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Suchfeld statt Auswahlliste: Textfeld, darunter die passenden Einträge (jedes eingegebene Wort muss
 * vorkommen, Groß-/Kleinschreibung und Umlaute egal). Auswahl per Klick, Pfeiltasten und Enter; Escape
 * verwirft. Das <select> bleibt unsichtbar bestehen und trägt den Wert (val(), 'change') – Code, der mit dem
 * Auswahlfeld arbeitet, bleibt unverändert.
 */
define('betreuung:suchauswahl', [], function () {

    const esc = s => $('<div>').text(s ?? '').html();
    const normal = s => String(s ?? '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();

    let stilDa = false;

    const stil = () => {
        if (stilDa) {
            return;
        }

        stilDa = true;
        $('head').append(`<style>
            .bt-such { position: relative; }
            .input-group > .bt-such { display: table-cell; width: 100%; }
            .bt-such > input { padding-right: 24px; }
            .bt-such > .bt-such-pfeil { position: absolute; right: 8px; top: 50%; transform: translateY(-50%);
                pointer-events: none; opacity: .5; font-size: 10px; }
            .bt-such > .dropdown-menu { width: 100%; max-height: 320px; overflow-y: auto; margin-top: 1px; }
            .bt-such > .dropdown-menu > li > a { white-space: normal; cursor: pointer; }
            .bt-such > .dropdown-menu > li.aktiv > a { background-color: var(--dropdown-link-hover-bg, #e8e8e8); }
            .bt-such > .dropdown-menu > li.bt-such-leer { padding: 3px 20px; }
        </style>`);
    };

    class Suchauswahl {

        constructor(select) {
            stil();

            this.$sel = $(select);
            this.klein = this.$sel.hasClass('input-sm');
            this.leer = this.$sel.find('option[value=""]').first().text().trim();

            this.$box = $('<div class="bt-such"></div>');
            this.$input = $(`<input type="text" class="form-control${this.klein ? ' input-sm' : ''}" autocomplete="off">`)
                .attr('placeholder', this.leer && this.leer !== '–' ? this.leer : 'Tippen zum Suchen …')
                .attr('title', this.$sel.attr('title') || null);
            this.$liste = $('<ul class="dropdown-menu"></ul>');
            this.$box.append(this.$input, '<span class="fas fa-chevron-down bt-such-pfeil"></span>', this.$liste);

            this.$sel.hide().after(this.$box);
            this.lesen();
            this.zeigeWert();

            this.$input
                .on('focus', () => {
                    this.$input.get(0).select();

                    // Fokus beim Öffnen der Maske: Liste erst beim Tippen bzw. Klicken
                    this.stumm || this.oeffnen('');
                })
                .on('click', () => this.$liste.is(':visible') || this.oeffnen(''))
                .on('input', () => this.oeffnen(this.$input.val()))
                .on('keydown', e => this.taste(e))
                .on('blur', () => setTimeout(() => this.verlassen(), 150));

            this.$liste.on('mousedown', 'li[data-i]', e => {
                e.preventDefault();
                this.waehlen(this.treffer[e.currentTarget.dataset.i]);
            });

            // Wert von außen gesetzt und 'change' ausgelöst
            this.$sel.on('change.suchauswahl', () => this.zeigeWert());
        }

        /** Einträge aus dem <select> lesen (mit Gruppen). */
        lesen() {
            this.eintraege = [];

            this.$sel.children().each((_, el) => {
                const gruppe = el.tagName === 'OPTGROUP' ? el.label : null;
                const optionen = gruppe ? $(el).children('option').toArray() : [el];

                optionen.forEach(o => {
                    if (o.value === '' || o.disabled) {
                        return;
                    }

                    const text = $(o).text().trim();

                    this.eintraege.push({wert: o.value, text: text, gruppe: gruppe, such: normal(text + ' ' + (gruppe || ''))});
                });
            });
        }

        zeigeWert() {
            const wert = this.$sel.val();
            const e = this.eintraege.find(x => x.wert === wert);

            this.$input.val(e ? e.text : '');
        }

        oeffnen(text) {
            const woerter = normal(text).split(/\s+/).filter(Boolean);

            this.treffer = this.eintraege.filter(e => woerter.every(w => e.such.includes(w)));

            const aktuell = this.$sel.val();
            let html = '';
            let gruppe;

            this.treffer.forEach((e, i) => {
                if (e.gruppe !== gruppe && e.gruppe) {
                    html += `<li class="dropdown-header">${esc(e.gruppe)}</li>`;
                }

                gruppe = e.gruppe;
                html += `<li data-i="${i}"${e.wert === aktuell ? ' class="selected"' : ''}><a>${esc(e.text)}</a></li>`;
            });

            this.$liste.html(html || '<li class="bt-such-leer text-muted">Keine Treffer</li>').show();
            this.markieren(text ? 0 : Math.max(0, this.treffer.findIndex(e => e.wert === aktuell)));
        }

        markieren(i) {
            this.aktiv = this.treffer.length ? Math.min(Math.max(i, 0), this.treffer.length - 1) : -1;

            const $li = this.$liste.find('li[data-i]').removeClass('aktiv');

            if (this.aktiv >= 0) {
                const el = $li.eq(this.aktiv).addClass('aktiv').get(0);

                el && el.scrollIntoView({block: 'nearest'});
            }
        }

        taste(e) {
            const offen = this.$liste.is(':visible');

            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                offen ? this.markieren(this.aktiv + (e.key === 'ArrowDown' ? 1 : -1)) : this.oeffnen('');
            } else if (e.key === 'Enter' && offen) {
                e.preventDefault();
                e.stopPropagation();
                this.aktiv >= 0 && this.waehlen(this.treffer[this.aktiv]);
            } else if (e.key === 'Escape' && offen) {
                e.preventDefault();
                e.stopPropagation();
                this.schliessen();
                this.zeigeWert();
            } else if (e.key === 'Tab' && offen && this.$input.val() !== this.textZumWert() && this.aktiv >= 0) {
                this.waehlen(this.treffer[this.aktiv]);
            }
        }

        textZumWert() {
            const e = this.eintraege.find(x => x.wert === this.$sel.val());

            return e ? e.text : '';
        }

        waehlen(e) {
            if (!e) {
                return;
            }

            this.schliessen();
            this.$input.val(e.text);

            if (this.$sel.val() !== e.wert) {
                this.$sel.val(e.wert).trigger('change');
            }
        }

        /** Feld verlassen: leeres Feld = keine Auswahl (falls erlaubt), sonst gewählten Text wiederherstellen. */
        verlassen() {
            if (this.$input.is(':focus')) {
                return;
            }

            this.schliessen();

            if (this.$input.val().trim() === '' && this.$sel.find('option[value=""]').length && this.$sel.val() !== '') {
                this.$sel.val('').trigger('change');
            }

            this.zeigeWert();
        }

        schliessen() {
            this.$liste.hide();
        }

        entfernen() {
            this.$sel.off('.suchauswahl').show();
            this.$box.remove();
        }
    }

    const instanz = el => $(el).data('suchauswahl');

    return {
        /** <select> in ein Suchfeld verwandeln (bzw. nach geänderten Optionen neu aufbauen). */
        init(el) {
            if (!el) {
                return;
            }

            this.destroy(el);
            $(el).data('suchauswahl', new Suchauswahl(el));
        },

        destroy(el) {
            const s = el && instanz(el);

            if (s) {
                s.entfernen();
                $(el).removeData('suchauswahl');
            }
        },

        /** Wert setzen und 'change' auslösen. */
        setValue(el, wert) {
            $(el).val(wert).trigger('change');
        },

        focus(el) {
            const s = el && instanz(el);

            if (s) {
                // nur dieses Fokussieren still (jQuery kann das Ereignis doppelt auslösen)
                s.stumm = true;
                s.$input.get(0).focus();
                setTimeout(() => s.stumm = false);
            } else {
                $(el).trigger('focus');
            }
        },
    };
});
