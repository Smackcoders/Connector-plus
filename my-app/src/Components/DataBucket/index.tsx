import { useSelector } from "react-redux";
import DataBucketListPage from "./DataBucketListPage"
import DataBucketViewPage from "./DataBucketViewPage";

export default function DataBuckets() {
    const bucketRender = useSelector((state: any) => state.bucket.bucketRender);
    console.log('bucketRender', 'color: #00a3cc', bucketRender);
    return (
        <>
            {bucketRender === "List" && <DataBucketListPage />}
            {bucketRender === "View" && <DataBucketViewPage />}

        </>
    )
}