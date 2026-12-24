import './style.scss';
import { getAdminThemeColors } from '@wordpress/admin-ui';
import apiFetch from '@wordpress/api-fetch';
import { createRoot, useEffect, useState } from '@wordpress/element';
import { ThemeProvider } from '@wordpress/theme';
import SettingsApp from './settings-app';
import type { AdminSettingsPayload } from './settings-app';

declare global {
	interface Window {
		lightblockSettings?: AdminSettingsPayload;
	}
}

function SettingsBootstrap() {
	const [ initial, setInitial ] = useState< AdminSettingsPayload | null >(
		() => window.lightblockSettings ?? null
	);

	useEffect( () => {
		if ( initial ) {
			return;
		}

		apiFetch< AdminSettingsPayload >( {
			path: '/lightblock/v1/settings',
		} ).then( ( payload ) => {
			setInitial( payload );
		} );
	}, [ initial ] );

	if ( ! initial ) {
		return null;
	}

	const themeColors = getAdminThemeColors();

	return (
		<ThemeProvider color={ themeColors }>
			<SettingsApp initial={ initial } />
		</ThemeProvider>
	);
}

function mountSettingsApp(): void {
	const container = document.getElementById( 'lightblock-settings-root' );
	if ( ! container ) {
		return;
	}

	createRoot( container ).render( <SettingsBootstrap /> );
}

if ( document.readyState === 'loading' ) {
	document.addEventListener( 'DOMContentLoaded', mountSettingsApp );
} else {
	mountSettingsApp();
}
