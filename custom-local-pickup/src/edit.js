import { useBlockProps, InspectorControls } from '@wordpress/block-editor';
import { PanelBody } from '@wordpress/components';

import { __ } from '@wordpress/i18n';

export const Edit = ( {} ) => {
	const blockProps = useBlockProps();
	return (
		<div { ...blockProps }>
			<InspectorControls>
				<PanelBody
					title={ __( 'Block options', 'custom-local-pickup' ) }
				>
					Options for the block go here.
				</PanelBody>
			</InspectorControls>
		</div>
	);
};
