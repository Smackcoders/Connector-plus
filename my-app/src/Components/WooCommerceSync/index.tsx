import WooCommerceSyncForm from "./Form"
import WCMappingSection from "./MappingSection"
import { useSelector } from "react-redux"
export default function WooCommerceSync() {
    const wcListRender = useSelector((state: any) => state.wcForm.wcListRender);

    // wcListRender can be null (show form), an object {name, data} (show mapping), or a string (legacy)
    const showForm = wcListRender === null;
    const showMapping =
        (typeof wcListRender === 'object' && wcListRender?.name === 'WcMappingSection') ||
        wcListRender === 'WcMappingSection';

    return (
        <>
            {showForm && <WooCommerceSyncForm />}
            {showMapping && <WCMappingSection />}
        </>
    )
}