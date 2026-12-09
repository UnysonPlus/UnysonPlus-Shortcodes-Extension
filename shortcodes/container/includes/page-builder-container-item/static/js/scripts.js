(function (fwe) {
	fwe.on('fw-builder:' + 'page-builder' + ':register-items', function (builder) {
		var PageBuilderContainerItem,
			PageBuilderContainerItemView,
			triggerEvent = function(itemModel, event, eventData) {
				event = 'fw:builder-type:{builder-type}:item-type:{item-type}:'
					.replace('{builder-type}', builder.get('type'))
					.replace('{item-type}', itemModel.get('type'))
					+ event;

				var data = {
					modal: itemModel.view ? itemModel.view.modal : null,
					item: itemModel,
					itemView: itemModel.view,
					shortcode: itemModel.get('shortcode'),
					builder: builder
				};

				fwEvents.trigger(event, eventData
					? Object.assign(eventData, data)
					: data
				);
			},
			getEventName = function(itemModel, event) {
				return 'fw:builder-type:{builder-type}:item-type:{item-type}:'
					.replace('{builder-type}', builder.get('type'))
					.replace('{item-type}', itemModel.get('type'))
					+ event;
			};

		PageBuilderContainerItemView = builder.classes.ItemView.extend({
			initialize: function (options) {
				this.defaultInitialize();

				this.initOptions = options;
				this.initOptions.templateData = this.initOptions.templateData || {};
			},
			template: fw.template(
								'<div class="pb-item-type-column pb-item custom-section custom-container">' +
				/**/'<div class="panel fw-row">' +
				/**//**/'<div class="panel-left fw-col-xs-6">' +
				/**//**//**//**/'<div class="column-title"><%= title %></div>' +
				/**//**/'</div>' +
				/**//**/'<div class="panel-right fw-col-xs-6">' +
				/**//**//**/'<div class="controls">' +

				/**//**//**//**/'<% if (hasOptions) { %>' +
				/**//**//**//**/'<i class="dashicons dashicons-admin-generic edit-options" data-hover-tip="<%- edit %>"></i>' +
				/**//**//**//**/'<%  } %>' +

				/**//**//**//**/'<i class="dashicons dashicons-admin-page custom-section-clone" data-hover-tip="<%- duplicate %>"></i>' +
				/**//**//**//**/'<i class="dashicons dashicons-no custom-section-delete" data-hover-tip="<%- remove %>"></i>' +
				/**//**//**//**/'<i class="dashicons dashicons-arrow-down custom-section-collapse" data-hover-tip="<%- collapse %>"></i>' +
				/**//**//**/'</div>' +
				/**//**/'</div>' +
				/**/'</div>' +
				/**/'<div class="builder-items"></div>' +
				'</div>'
			),
			render: function () {
				{
					var title = this.initOptions.templateData.title,
						titleTemplate = itemData().title_template;

					if (titleTemplate && this.model.get('atts')) {
						try {
							title = fw.template(
								jQuery.trim(titleTemplate),
								{
									evaluate: /\{\{([\s\S]+?)\}\}/g,
									interpolate: /\{\{=([\s\S]+?)\}\}/g,
									escape: /\{\{-([\s\S]+?)\}\}/g
								}
							)({
								o: this.model.get('atts'),
								title: title
							});
						} catch (e) {
							console.error('$cfg["page_builder"]["title_template"]', e.message);

							title = fw.template('<%= title %>')({title: title});
						}
					} else {
						title = fw.template('<%= title %>')({title: title});
					}
				}

				this.defaultRender(
					jQuery.extend({}, this.initOptions.templateData, {title: title})
				);

				this.$el[this.model.get('fw-collapse') ? 'addClass' : 'removeClass']('pb-item-section-collapsed');

				/**
				 * Other scripts can append/prepend other control $elements
				 */
				fwEvents.trigger('fw:page-builder:shortcode:container:controls', {
					$controls: this.$('.controls:first'),
					model: this.model,
					builder: builder
				});
			},
			events: {
				'click': 'editOptions',
				'click .edit-options': 'editOptions',
				'click .custom-section-clone': 'cloneItem',
				'click .custom-section-delete': 'removeItem',
				'click .custom-section-collapse': 'collapseItem',
				'mouseenter': 'prefetchOptions',
				'mouseleave': 'cancelPrefetchOptions'
			},
			prefetchOptions: function () {
				// Pointer resting on the item: build its options panel now, so the
				// click opens it from the cache instead of waiting on the server.
				if (this._prefetchTimer || fw.isEmpty(this.initOptions.modalOptions)
					|| !fw.options || !fw.options.fetchHtml || !fw.options.fetchHtml.prefetch) {
					return;
				}

				var view = this;

				this._prefetchTimer = setTimeout(function () {
					view._prefetchTimer = 0;
					fw.options.fetchHtml.prefetch(view.initOptions.modalOptions, view.model.get('atts'), { remote_tabs: true });
				}, 150);
			},
			cancelPrefetchOptions: function () {
				clearTimeout(this._prefetchTimer);
				this._prefetchTimer = 0;
			},
			lazyInitModal: function () {
				this.lazyInitModal = function (){};

				if (fw.isEmpty(this.initOptions.modalOptions)) {
					return;
				}

				var eventData = {modalSettings: {buttons: []}};

				/**
				 * eventData.modalSettings can be changed by reference
				 */
				triggerEvent(this.model, 'options-modal:settings', eventData);

				// Migrate legacy value-shapes before the modal renders the raw saved atts
				// (get_value_from_attributes PHP is NOT called on normal builder load). The
				// Background Pattern picker changed from a scalar select to a popover
				// multi-picker { pattern }; a legacy scalar would throw an illegal-string-offset
				// in the multi-picker PHP _render (blank "error:" modal), so normalise it here.
				this.model.set('atts', migrateContainerAtts(this.model.get('atts')));

				this.modal = new fw.OptionsModal({
					title: 'Container',
					options: this.initOptions.modalOptions,
					values: this.model.get('atts'),
					size: this.initOptions.modalSize,
					headerElements: itemData().header_elements
				}, eventData.modalSettings);

				this.listenTo(this.modal, 'change:values', function (modal, values) {
					this.model.set('atts', values);
				});

				this.listenTo(this.modal, {
					'open': function(){
						fwEvents.trigger(getEventName(this.model, 'options-modal:open'), {
							modal: this.modal,
							item: this.model,
							itemView: this
						});
					},
					'render': function(){
						fwEvents.trigger(getEventName(this.model, 'options-modal:render'), {
							modal: this.modal,
							item: this.model,
							itemView: this
						});
					},
					'close': function(){
						fwEvents.trigger(getEventName(this.model, 'options-modal:close'), {
							modal: this.modal,
							item: this.model,
							itemView: this
						});
					},
					'change:values': function(){
						fwEvents.trigger(getEventName(this.model, 'options-modal:change:values'), {
							modal: this.modal,
							item: this.model,
							itemView: this
						});
					}
				});
			},
			editOptions: function (e) {
				e.stopPropagation();

				this.lazyInitModal();

				if (!this.modal) {
					return;
				}

				var flow = {cancelModalOpening: false};

				fwEvents.trigger('fw:page-builder:shortcode:container:modal:before-open', {
					modal: this.modal,
					model: this.model,
					builder: builder,
					flow: flow
				});

				if (! flow.cancelModalOpening) {
					this.modal.open();
				}
			},
			cloneItem: function (e) {
				e.stopPropagation();

				var index = this.model.collection.indexOf(this.model),
					attributes = this.model.toJSON(),
					_items = attributes['_items'],
					clonedContainer;

				delete attributes['_items'];

				clonedContainer = new PageBuilderContainerItem(attributes);

				triggerEvent(clonedContainer, 'clone-item:before');

				this.model.collection.add(clonedContainer, {at: index + 1});
				clonedContainer.get('_items').reset(_items);
			},
			removeItem: function (e) {
				e.stopPropagation();

				this.remove();
				this.model.collection.remove(this.model);
			},
			collapseItem: function (e) {
				e.stopPropagation();

				this.model.set('fw-collapse', !this.model.get('fw-collapse'));
			}
		});

		PageBuilderContainerItem = builder.classes.Item.extend({
			defaults: {
				type: 'container'
			},
			initialize: function() {
				this.view = new PageBuilderContainerItemView({
					id: 'page-builder-item-' + this.cid,
					model: this,
					modalOptions: itemData().options,
					modalSize: itemData().popup_size,
					templateData: {
						hasOptions: !!itemData().options,
						edit : itemData().l10n.edit,
						duplicate : itemData().l10n.duplicate,
						remove : itemData().l10n.remove,
						collapse : itemData().l10n.collapse,
						title: itemData().title
					}
				});

				this.defaultInitialize();
			},
			allowIncomingType: function (type) {
				// A container holds COLUMNS. Never a section-like item, and never another
				// container (containers don't nest — a section is the only place a container lives).
				if (type === 'container') {
					return false;
				}
				if (
					window.fwSectionLikeTypes
					&& typeof window.fwSectionLikeTypes.isSectionLike === 'function'
				) {
					return !window.fwSectionLikeTypes.isSectionLike(type);
				}
				return 'section' !== type;
			},
			allowDestinationType: function (type) {
				// A container may only be dropped INSIDE a section (section-like). Not at the
				// root, not inside a column, not inside another container.
				if (
					window.fwSectionLikeTypes
					&& typeof window.fwSectionLikeTypes.isSectionLike === 'function'
				) {
					return window.fwSectionLikeTypes.isSectionLike(type);
				}
				return 'section' === type;
			}
		});

		builder.registerItemClass(PageBuilderContainerItem);
	});

	// Normalise legacy container atts to current value-shapes (mirrors the section item's
	// migrateSectionAtts). Currently: background_pattern scalar id → multi-picker { pattern }.
	function migrateContainerAtts (atts) {
		if (!fw.isObject(atts)) {
			return atts;
		}
		if (Object.prototype.hasOwnProperty.call(atts, 'background_pattern') && !fw.isObject(atts.background_pattern)) {
			atts = fw.clone(atts);
			var v = atts.background_pattern;
			v = (v === null || typeof v === 'undefined') ? '' : String(v);
			atts.background_pattern = {pattern: (v === '' ? 'none' : v)};
		}
		return atts;
	}

	function itemData () {
		return page_builder_item_type_container_data;
	}
})(fwEvents);
