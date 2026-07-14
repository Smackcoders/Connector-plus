import { useSelector, useDispatch } from 'react-redux';
import { useEffect } from 'react';
import FormListPage from './FormListPage';
import AddForm from './AddForm';
import axios from "axios";
import { setZoho } from '../../Store/Slice/configurationSlice';
import { setSalesForce } from '../../Store/Slice/configurationSlice';
import MappingSection from './MappingSection';

declare const smack_ccp_data: { ajax_url: string; nonce: string; admin_page_url: string; imagePath: string; callback_url: string; redirect_url: string } | undefined;
export default function FormManagement() {
    const dispatch = useDispatch()
    const formRender = useSelector((state: any) => state.form.formRender);
    const currentUrl = window.location.href
    const { zoho } = useSelector((state: any) => state.config);
    const { salesForce } = useSelector((state: any) => state.config);
    return (
        <>
            {formRender === null && <FormListPage />}
            {formRender === "AddForm" && <AddForm />}
            {formRender === "MappingSection" && <MappingSection />}

        </>
    )
}