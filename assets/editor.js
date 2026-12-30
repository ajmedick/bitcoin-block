(function (wp) {
  'use strict';
  const el = wp.element.createElement, __ = wp.i18n.__;
  wp.blocks.registerBlockType('bitcoin-block/price', {
    edit: function ({attributes: a, setAttributes}) {
      return el(wp.element.Fragment, null,
        el(wp.blockEditor.InspectorControls, null,
          el(wp.components.PanelBody, {title: __('Bitcoin Block', 'bitcoin-block')},
            el(wp.components.SelectControl, {label: __('Currency', 'bitcoin-block'), value: a.currency,
              options: ['USD','EUR','GBP'].map(value => ({label:value,value})), onChange: currency => setAttributes({currency})}),
            el(wp.components.SelectControl, {label: __('Theme', 'bitcoin-block'), value:a.theme,
              options:[{label:__('Dark','bitcoin-block'),value:'dark'},{label:__('Light','bitcoin-block'),value:'light'}],onChange:theme=>setAttributes({theme})}),
            el(wp.components.ToggleControl, {label:__('Satoshi converter','bitcoin-block'),checked:a.converter,onChange:converter=>setAttributes({converter})})
          )),
        el('div', wp.blockEditor.useBlockProps({className:'bitcoin-block bitcoin-block--'+a.theme}),
          el('div',{className:'bitcoin-block__header'},el('span',{className:'bitcoin-block__logo','aria-hidden':true},'₿'),el('span',null,el('strong',null,'Bitcoin'),el('small',null,'BTC / '+a.currency))),
          el('div',{className:'bitcoin-block__price'},a.currency+' 100,000.00'),
          el('div',{className:'bitcoin-block__meta'},__('Illustrative preview. Enable price data in Settings → Bitcoin Block.','bitcoin-block')),
          a.converter && el('div',{className:'bitcoin-block__converter'},el('span',null,'100,000 sats'),el('strong',null,a.currency+' 100.00'))
        )
      );
    },
    save: function () { return null; }
  });
})(window.wp);
