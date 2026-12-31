(function (wp) {
  'use strict';
  const el = wp.element.createElement, __ = wp.i18n.__;
  wp.blocks.registerBlockType('bitcoin-block/price', {
    edit: function ({attributes: a, setAttributes}) {
      return el(wp.element.Fragment, null,
        el(wp.blockEditor.InspectorControls, null,
          el(wp.components.PanelBody, {title: __('Bitcoin Block', 'bitcoin-block-by-alex-medick')},
            el(wp.components.SelectControl, {label: __('Currency', 'bitcoin-block-by-alex-medick'), value: a.currency,
              options: ['USD','EUR','GBP'].map(value => ({label:value,value})), onChange: currency => setAttributes({currency})}),
            el(wp.components.SelectControl, {label: __('Theme', 'bitcoin-block-by-alex-medick'), value:a.theme,
              options:[{label:__('Dark','bitcoin-block-by-alex-medick'),value:'dark'},{label:__('Light','bitcoin-block-by-alex-medick'),value:'light'}],onChange:theme=>setAttributes({theme})})
          )),
        el('div', wp.blockEditor.useBlockProps({className:'bitcoin-block bitcoin-block--'+a.theme}),
          el('div',{className:'bitcoin-block__header'},el('span',{className:'bitcoin-block__logo','aria-hidden':true},'₿'),el('span',null,el('strong',null,'Bitcoin'),el('small',null,'BTC / '+a.currency))),
          el('div',{className:'bitcoin-block__quote'},
            el('div',{className:'bitcoin-block__unit'},'1 BTC ='),
            el('div',{className:'bitcoin-block__price'},a.currency+' 100,000.00'),
            el('div',{className:'bitcoin-block__movement bitcoin-block__movement--up'},el('span',null,'↗ +2.34%'),el('small',null,__('24h change','bitcoin-block-by-alex-medick')))),
          el('div',{className:'bitcoin-block__meta'},__('Illustrative preview. Enable price data in Settings → Bitcoin Block.','bitcoin-block-by-alex-medick'))
        )
      );
    },
    save: function () { return null; }
  });
})(window.wp);
