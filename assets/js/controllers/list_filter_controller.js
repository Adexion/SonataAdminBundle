/*!
 * This file is part of the Sonata Project package.
 *
 * (c) Thomas Rabaix <thomas.rabaix@sonata-project.org>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Adapted from byteworks/sonata-theme-bundle (c) 2026 Byteworks GmbH, MIT license.

import { Controller } from '@hotwired/stimulus';
import { controlReset } from '../core/utils';

/*
 * The filters under the column headers. Their fields belong to the filter form through the attribute "form", because
 * the table sits in the batch form. There is no filter button: a choice applies at once, a typed value on Enter or
 * when its field is left.
 */
export default class extends Controller {
  static values = { form: String };

  connect() {
    this.changed = new Set();
    this.assignForm();
    // Select2 reports changes through jQuery only, which data-action does not see
    jQuery(this.element).on('change.sonata-list-filter', 'select', () => this.submit());
  }

  disconnect() {
    jQuery(this.element).off('.sonata-list-filter');
  }

  change({ target }) {
    if (target.matches('input[type="checkbox"], input[type="radio"]')) {
      this.submit();
    } else if (target.name) {
      this.changed.add(target);
    }
  }

  // moving between the fields of one filter (e.g. the two dates of a range) does not apply it yet
  leave(event) {
    if (
      !this.changed.has(event.target) ||
      event.target.closest('.sonata-list-filter-field')?.contains(event.relatedTarget)
    ) {
      return;
    }
    this.submit();
  }

  // without this, Enter would submit the batch form around the table
  enter(event) {
    if (event.defaultPrevented || !event.target.matches('input, select')) {
      return;
    }
    event.preventDefault();
    this.submit();
  }

  clear({ currentTarget }) {
    this.fields(currentTarget.closest('.sonata-list-filter')).forEach((field) =>
      controlReset(field)
    );
    this.submit();
  }

  // several events of one action submit once
  submit() {
    if (this.pending) {
      return;
    }
    this.pending = true;
    setTimeout(() => {
      this.pending = false;
      this.assignForm();
      document.getElementById(this.formValue)?.requestSubmit();
    });
  }

  // compound widgets and widgets built by scripts do not get the attribute from the template
  assignForm() {
    this.fields(this.element).forEach((field) => field.setAttribute('form', this.formValue));
  }

  fields(element) {
    return element.querySelectorAll('input[name], select[name], textarea[name]');
  }
}
