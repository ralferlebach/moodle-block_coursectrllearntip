// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Filters, detail panel, keyboard use and refreshing of the Learn Tip block.
 *
 * The block is complete without this module: tiles are links to the activity in the course.
 * All handlers sit on the block's outer element, so replaced content needs no new binding.
 *
 * @module     block_coursectrllearntip/block
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {loadFragment} from 'core/fragment';
import {getString} from 'core/str';
import {replaceNode} from 'core/templates';

const PREFIX = 'block_coursectrllearntip';
const region = (name) => `[data-region="${PREFIX}-${name}"]`;
const TILE = `a.${PREFIX}-tile`;

/** Blocks this module looks after, by context id. */
const active = new Set();

/**
 * Tiles that the current filter shows, in course order.
 *
 * @param {HTMLElement} content Block content.
 * @returns {HTMLElement[]}
 */
const visibleTiles = (content) =>
    [...content.querySelectorAll(`${region('tile')}:not([hidden]) ${TILE}`)];

/**
 * Make one tile the only stop of the Tab key; the arrow keys reach the others.
 *
 * @param {HTMLElement} content Block content.
 * @param {HTMLElement|undefined} current Tile, default: the first visible one.
 */
const setStop = (content, current) => {
    content.querySelectorAll(TILE).forEach((tile) => tile.setAttribute('tabindex', '-1'));
    (current || visibleTiles(content)[0])?.setAttribute('tabindex', '0');
};

/**
 * Close the detail panel.
 *
 * @param {HTMLElement} content Block content.
 */
const closeDetails = (content) => {
    const panel = content.querySelector(region('details'));
    if (panel) {
        panel.hidden = true;
        panel.replaceChildren();
    }
    content.querySelectorAll(`${TILE}[aria-expanded="true"]`).forEach((tile) => tile.setAttribute('aria-expanded', 'false'));
};

/**
 * Show only the tiles of a filter.
 *
 * @param {HTMLElement} content Block content.
 * @param {string} filter all | reachable | open
 */
const applyFilter = (content, filter) => {
    closeDetails(content);
    content.dataset.filter = filter;
    content.querySelectorAll('[data-filter][aria-pressed]').forEach((button) => {
        button.setAttribute('aria-pressed', button.dataset.filter === filter ? 'true' : 'false');
    });
    content.querySelectorAll(region('tile')).forEach((item) => {
        item.hidden = filter !== 'all' && item.dataset[filter] !== '1';
    });
    content.querySelectorAll(region('section')).forEach((section) => {
        section.hidden = !section.querySelector(`${region('tile')}:not([hidden])`);
    });
    const none = content.querySelector(region('nomatch'));
    if (none) {
        none.hidden = visibleTiles(content).length > 0;
    }
    setStop(content);
};

/**
 * Prepare freshly rendered content.
 *
 * @param {HTMLElement} content Block content.
 * @param {string} filter Filter to apply.
 */
const prepare = (content, filter) => {
    const filters = content.querySelector(region('filters'));
    if (!filters) {
        return;
    }
    filters.hidden = false;
    const panel = content.querySelector(region('details'));
    content.querySelectorAll(TILE).forEach((tile) => {
        tile.setAttribute('role', 'button');
        tile.setAttribute('aria-expanded', 'false');
        tile.setAttribute('aria-controls', panel.id);
    });
    applyFilter(content, filter);
};

/**
 * Show the details of a tile, or close them when they are open.
 *
 * @param {HTMLElement} content Block content.
 * @param {HTMLElement} tile Tile.
 */
const toggleDetails = async(content, tile) => {
    const open = tile.getAttribute('aria-expanded') === 'true';
    closeDetails(content);
    setStop(content, tile);
    if (open) {
        return;
    }
    const details = JSON.parse(tile.dataset.details);
    const panel = content.querySelector(region('details'));
    const openlabel = await getString('open_activity', PREFIX, details.name);
    const heading = document.createElement('p');
    heading.className = 'mb-1';
    // The name leads to the place in the course, the magnifier into the activity.
    const name = document.createElement(details.position ? 'a' : 'span');
    name.textContent = details.name;
    if (details.position) {
        name.href = details.position;
    }
    heading.append(name);
    if (details.view) {
        const view = document.createElement('a');
        view.href = details.view;
        view.className = 'ms-2 ml-2';
        view.title = openlabel;
        view.setAttribute('aria-label', openlabel);
        const icon = document.createElement('i');
        icon.className = 'icon fa fa-magnifying-glass fa-search fa-fw';
        icon.setAttribute('aria-hidden', 'true');
        view.append(icon);
        heading.append(view);
    }
    const list = document.createElement('ul');
    list.className = 'mb-0';
    details.lines.forEach((line) => {
        const item = document.createElement('li');
        item.textContent = line;
        list.append(item);
    });
    panel.replaceChildren(heading, list);
    panel.hidden = false;
    tile.setAttribute('aria-expanded', 'true');
};

/**
 * Arrow keys, Home and End move between the visible tiles; Escape closes the details.
 *
 * @param {HTMLElement} content Block content.
 * @param {KeyboardEvent} event Event.
 */
const handleKey = (content, event) => {
    if (event.key === 'Escape') {
        closeDetails(content);
        return;
    }
    const tile = event.target.closest(TILE);
    if (!tile) {
        return;
    }
    if (event.key === ' ') {
        event.preventDefault();
        toggleDetails(content, tile);
        return;
    }
    const tiles = visibleTiles(content);
    const index = tiles.indexOf(tile);
    const rtl = document.documentElement.dir === 'rtl' ? -1 : 1;
    const target = {
        ArrowRight: index + rtl,
        ArrowDown: index + 1,
        ArrowLeft: index - rtl,
        ArrowUp: index - 1,
        Home: 0,
        End: tiles.length - 1,
    }[event.key];
    if (target === undefined) {
        return;
    }
    event.preventDefault();
    if (tiles[target]) {
        setStop(content, tiles[target]);
        tiles[target].focus();
    }
};

/**
 * Load the content again, keeping the filter. A failure keeps the old content and offers another try.
 *
 * @param {number} contextid Block context.
 */
const refresh = async(contextid) => {
    const find = () => document.querySelector(`${region('content')}[data-contextid="${contextid}"]`);
    const content = find();
    if (!content || content.getAttribute('aria-busy') === 'true') {
        return;
    }
    const filter = content.dataset.filter || 'all';
    content.setAttribute('aria-busy', 'true');
    try {
        const {html, js} = await new Promise((resolve, reject) => {
            loadFragment(PREFIX, 'content', contextid, {}).then((html, js) => resolve({html, js})).catch(reject);
        });
        await replaceNode(content, html, js);
        prepare(find(), filter);
    } catch (error) {
        content.removeAttribute('aria-busy');
        const [message, retry] = await Promise.all([getString('refresh_failed', PREFIX), getString('retry', PREFIX)]);
        content.querySelector(region('refresherror'))?.remove();
        const box = document.createElement('div');
        box.className = 'alert alert-warning small p-2';
        box.dataset.region = `${PREFIX}-refresherror`;
        box.setAttribute('role', 'alert');
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'btn btn-sm btn-secondary ms-2 ml-2';
        button.dataset.action = `${PREFIX}-refresh`;
        button.textContent = retry;
        box.append(message, button);
        content.prepend(box);
    }
};

/**
 * Start the module for one block. A second call for the same block does nothing.
 *
 * @param {number} contextid Block context.
 */
export const init = (contextid) => {
    const content = document.querySelector(`${region('content')}[data-contextid="${contextid}"]`);
    if (!content || active.has(contextid)) {
        return;
    }
    active.add(contextid);
    prepare(content, 'all');
    const inBlock = (event) => event.target.closest?.(`${region('content')}[data-contextid="${contextid}"]`);
    document.addEventListener('click', (event) => {
        const block = inBlock(event);
        if (!block) {
            return;
        }
        const tile = event.target.closest(TILE);
        const filter = event.target.closest('button[data-filter]');
        if (tile && !event.ctrlKey && !event.metaKey && !event.shiftKey) {
            event.preventDefault();
            toggleDetails(block, tile);
        } else if (filter) {
            applyFilter(block, filter.dataset.filter);
        } else if (event.target.closest(`[data-action="${PREFIX}-refresh"]`)) {
            refresh(contextid);
        }
    });
    document.addEventListener('keydown', (event) => {
        const block = inBlock(event);
        if (block) {
            handleKey(block, event);
        }
    });
    // Moodle announces a completion the learner ticked on the course page (core_course/events).
    document.addEventListener('core_course:manualcompletiontoggled', () => refresh(contextid));
};
