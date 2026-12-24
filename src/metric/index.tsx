import { registerBlockType } from '@wordpress/blocks';
import type { BlockConfiguration } from '@wordpress/blocks';
import './style.scss';
import Edit from './edit';
import metadata from './block.json';
import type { DataSource } from '../shared/types';

export type MetricAttributes = {
	title: string;
	source: DataSource;
	showDescriptions: boolean;
	showMeta: boolean;
};

const icon = (
	<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
		<rect x="3" y="4" width="8" height="6" rx="1" fill="currentColor" />
		<rect
			x="13"
			y="4"
			width="8"
			height="6"
			rx="1"
			fill="currentColor"
			fillOpacity="0.45"
		/>
		<rect
			x="3"
			y="12"
			width="8"
			height="6"
			rx="1"
			fill="currentColor"
			fillOpacity="0.45"
		/>
		<rect x="13" y="12" width="8" height="6" rx="1" fill="currentColor" />
		<rect
			x="3"
			y="20"
			width="18"
			height="2"
			rx="1"
			fill="currentColor"
			fillOpacity="0.3"
		/>
	</svg>
);

registerBlockType< MetricAttributes >(
	metadata as unknown as BlockConfiguration< MetricAttributes >,
	{
		icon,
		edit: Edit,
	}
);
