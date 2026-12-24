import { registerBlockType } from '@wordpress/blocks';
import type { BlockConfiguration } from '@wordpress/blocks';
import './style.scss';
import Edit from './edit';
import metadata from './block.json';
import type { CategorySlug, DataSource, GaugeSize } from '../shared/types';

export type GaugeAttributes = {
	category: CategorySlug;
	source: DataSource;
	size: GaugeSize;
	showLabel: boolean;
};

const icon = (
	<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
		<circle
			cx="12"
			cy="12"
			r="9"
			fill="none"
			stroke="currentColor"
			strokeWidth="2"
			strokeOpacity="0.25"
		/>
		<circle
			cx="12"
			cy="12"
			r="9"
			fill="none"
			stroke="currentColor"
			strokeWidth="2"
			strokeLinecap="round"
			strokeDasharray="42 15"
			transform="rotate(-90 12 12)"
		/>
	</svg>
);

registerBlockType< GaugeAttributes >(
	metadata as unknown as BlockConfiguration< GaugeAttributes >,
	{
		icon,
		edit: Edit,
	}
);
