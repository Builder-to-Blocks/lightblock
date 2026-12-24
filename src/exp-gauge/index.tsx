import { registerBlockType } from '@wordpress/blocks';
import type { BlockConfiguration } from '@wordpress/blocks';
import './style.scss';
import Edit from './edit';
import metadata from './block.json';
import type { DataSource, ExpGaugeInitialState } from '../shared/types';

export type ExpGaugeAttributes = {
	source: DataSource;
	initialState: ExpGaugeInitialState;
	showLabel: boolean;
};

const icon = (
	<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
		<circle
			cx="12"
			cy="12"
			r="5"
			fill="none"
			stroke="currentColor"
			strokeWidth="1.8"
		/>
		<circle
			cx="12"
			cy="12"
			r="9.5"
			fill="none"
			stroke="currentColor"
			strokeWidth="1.8"
			strokeDasharray="10 3"
			strokeLinecap="round"
		/>
	</svg>
);

registerBlockType< ExpGaugeAttributes >(
	metadata as unknown as BlockConfiguration< ExpGaugeAttributes >,
	{
		icon,
		edit: Edit,
	}
);
