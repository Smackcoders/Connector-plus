import * as React from 'react';
import {
    Table, TableBody, TableCell, TableContainer, TableHead, TableRow,
    Paper, IconButton, TablePagination, Box, Typography, Snackbar, Alert, Button, Stack, TextField, InputAdornment, Tooltip, Dialog, DialogTitle, DialogContent, Slide, Chip
} from '@mui/material';
import CloseIcon from '@mui/icons-material/Close';
import SearchIcon from '@mui/icons-material/Search';
import { useState } from 'react';
import { useSelector, useDispatch } from 'react-redux';
import axios from "axios";
import { setBucketRender } from "../../../Store/Slice/databucketSlice";
import EditIcon from '@mui/icons-material/Edit';
import DeleteIcon from '@mui/icons-material/Delete';
import AddIcon from '@mui/icons-material/Add';
import SyncIcon from '@mui/icons-material/Sync';
import { setCusDialogOpen } from '../../../Store/Slice/databucketSlice';
import AddCustomFields from './AddCustomFields';
import { TransitionProps } from '@mui/material/transitions';

declare const smack_ccp_data: { ajax_url: string; nonce: string; admin_page_url: string; imagePath: string; callback_url: string } | undefined;

const Transition = React.forwardRef(function Transition(
    props: TransitionProps & { children: React.ReactElement },
    ref: React.Ref<unknown>,
) {
    return <Slide direction="up" ref={ref} {...props} />;
});

// Original Dummy Data for Sidebar
const menuData: Record<string, any[]> = {
    Menu1: [{ formName: 'Form 1' }],
    Menu2: [{ formName: 'Form 3' }],
    Menu3: [{ formName: 'Form 4' }],
};

export default function DenseTableWithMenu() {
    const dispatch = useDispatch();
    const cusDialogOpen = useSelector((state: any) => state.bucket.cusDialogOpen);
    const bucketValue = useSelector((state: any) => state.bucket.bucketValue);

    const [selectedMenu, setSelectedMenu] = useState<string>('Menu1');
    const [searchTerm, setSearchTerm] = useState<string>('');
    const [page, setPage] = useState(0);
    const [rowsPerPage, setRowsPerPage] = useState(5);
    const [snackOpen, setSnackOpen] = useState(false);
    const [snackMessage, setSnackMessage] = useState("");
    const [snackSeverity, setSnackSeverity] = useState<"success" | "error" | "info">("success");

    const handleChangePage = (_event: unknown, newPage: number) => setPage(newPage);
    const handleChangeRowsPerPage = (event: React.ChangeEvent<HTMLInputElement>) => {
        setRowsPerPage(parseInt(event.target.value, 10));
        setPage(0);
    };

    const handleDialogClose = (event: object, reason?: string) => {
        if (reason === "backdropClick") return;
        dispatch(setCusDialogOpen(false));
    };

    const handleResync = async () => {
        if (!bucketValue?.id) {
            setSnackMessage("No log ID found for resync.");
            setSnackSeverity("error");
            setSnackOpen(true);
            return;
        }

        const formData = new FormData();
        formData.append("action", "smack_ccp_resync_log");
        formData.append("log_id", bucketValue.id);
        formData.append("securekey", smack_ccp_data?.nonce || "default_nonce_value");

        try {
            const response = await axios({
                url: smack_ccp_data?.ajax_url,
                method: "post",
                data: formData,
                headers: { "Content-Type": "multipart/form-data" },
            });

            if (response.data.success) {
                setSnackMessage("Resync successful!");
                setSnackSeverity("success");
                setSnackOpen(true);
                setTimeout(() => { dispatch(setBucketRender("List")); }, 1500);
            } else {
                setSnackMessage("Resync failed.");
                setSnackSeverity("error");
                setSnackOpen(true);
            }
        } catch (error) {
            setSnackMessage("Error during resync.");
            setSnackSeverity("error");
            setSnackOpen(true);
        }
    };

    // Combine Data for Horizontal Table
    let tableHeaders: string[] = ['Data Source'];
    let tableRows: any[] = [];
    
    if (bucketValue) {
        const subData = bucketValue.submission_data || {};
        const crmData = bucketValue.crm_payload || {};
        const apiResponse = bucketValue.response || {};
        
        // Handle array payloads (bulk sync)
        const subDataArray = Array.isArray(subData) ? subData : [subData];
        const crmDataArray = Array.isArray(crmData) ? crmData : [crmData];

        // Get all unique keys for columns
        const allKeys = Array.from(new Set([
            ...subDataArray.flatMap(item => Object.keys(item || {})),
            ...crmDataArray.flatMap(item => Object.keys(item || {}))
        ]));
        
        tableHeaders = ['Data Source', 'Status', 'Time', 'Return ID', 'System Message', ...allKeys];

        // Helper to extract individual messages from the CRM API Response
        const getApiResponseMessage = (index: number) => {
            try {
                if (Array.isArray(apiResponse)) {
                    return apiResponse[index]?.message || apiResponse[index]?.error?.message || apiResponse[index]?.status || '-';
                } else if (apiResponse && typeof apiResponse === 'object') {
                    if (Array.isArray(apiResponse.data)) {
                        return apiResponse.data[index]?.message || apiResponse.data[index]?.details?.message || apiResponse.data[index]?.status || '-';
                    }
                    if (index === 0) {
                        return apiResponse.message || apiResponse.error?.message || apiResponse.status || '-';
                    }
                }
            } catch(e) {}
            return '-';
        };

        // Add Submission Data Row (usually just 1 for a form submission)
        subDataArray.forEach((subObj, index) => {
            const rowData: any = { 
                'Data Source': `Submission Data ${subDataArray.length > 1 ? '#' + (index + 1) : '(WordPress)'}`,
                'Status': index === 0 ? <Chip label={(bucketValue.status || 'Unknown').toUpperCase()} color={bucketValue.status === 'success' ? 'success' : 'error'} size="small" sx={{ height: '20px', fontSize: '10px' }} /> : '-',
                'Time': index === 0 ? bucketValue.submitted_at : '-',
                'Return ID': index === 0 ? bucketValue.return_id : '-',
                'System Message': index === 0 ? (bucketValue.message || '-') : '-'
            };
            allKeys.forEach(key => {
                rowData[key] = subObj[key] !== undefined ? (typeof subObj[key] === 'object' ? JSON.stringify(subObj[key]) : String(subObj[key])) : '-';
            });
            tableRows.push(rowData);
        });

        // Add CRM Payload Rows
        crmDataArray.forEach((crmObj, index) => {
            const rowData: any = { 
                'Data Source': `Mapped Payload ${crmDataArray.length > 1 ? '#' + (index + 1) : '(CRM)'}`,
                'Status': '-',
                'Time': '-',
                'Return ID': '-',
                'System Message': getApiResponseMessage(index)
            };
            allKeys.forEach(key => {
                rowData[key] = crmObj[key] !== undefined ? (typeof crmObj[key] === 'object' ? JSON.stringify(crmObj[key]) : String(crmObj[key])) : '-';
            });
            tableRows.push(rowData);
        });
    }

    // Filter rows based on search term
    const filteredRows = tableRows.filter((row) => {
        const searchText = searchTerm.toLowerCase();
        return tableHeaders.some(header => 
            row[header] && row[header].toString().toLowerCase().includes(searchText)
        );
    });

    return (
        <Box sx={{ display: 'flex', flexDirection: { xs: 'column', md: 'row' }, gap: 3, p: 1 }}>
            
            {/* Sidebar - Restored to original visible state */}
            <Box sx={{ display: 'none', width: { xs: '100%', md: 200 }, flexShrink: 0, backgroundColor: '#ffffff', p: 2.5, border: '1px solid #eaedf2', borderRadius: '12px', height: 'fit-content' }}>
                <Box sx={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', mb: 3 }}>
                    <Typography variant="overline" sx={{ fontWeight: 600, color: '#3858e9', lineHeight: 1.4, textTransform: 'uppercase', letterSpacing: '1px', fontSize: '13px' }}>
                        Custom Fields
                    </Typography>
                    <Tooltip title="Add Custom Field" arrow>
                        <IconButton size="small" onClick={() => dispatch(setCusDialogOpen(true))} sx={{ backgroundColor: '#f8fafc', color: '#3858e9', border: '1px solid #eaedf2', borderRadius: '6px' }}>
                            <AddIcon fontSize="small" />
                        </IconButton>
                    </Tooltip>
                </Box>
                <Stack spacing={1}>
                    {Object.keys(menuData).map((menuKey) => (
                        <Box key={menuKey} 
                             sx={{ padding: '10px 16px', backgroundColor: selectedMenu === menuKey ? '#f8fafc' : 'transparent', color: selectedMenu === menuKey ? '#3858e9' : '#50575e', borderRadius: '8px', cursor: 'pointer', fontWeight: 600, fontSize: '13px', display: 'flex', justifyContent: 'space-between', alignItems: 'center', border: selectedMenu === menuKey ? '1px solid #cbd5e1' : '1px solid transparent' }}
                             onClick={() => { setSelectedMenu(menuKey); setSearchTerm(''); setPage(0); }}>
                            <span>{menuKey}</span>
                            {selectedMenu === menuKey && (
                                <Box sx={{ display: 'flex', gap: '4px' }}>
                                    <IconButton size="small" sx={{ p: 0.5, color: '#3858e9' }}><EditIcon sx={{ fontSize: '16px' }} /></IconButton>
                                    <IconButton size="small" sx={{ p: 0.5, color: '#ef4444' }}><DeleteIcon sx={{ fontSize: '16px' }} /></IconButton>
                                </Box>
                            )}
                        </Box>
                    ))}
                </Stack>
            </Box>

            {/* Table Section - Single Unified Layout */}
            <Box sx={{ flex: 1, display: 'flex', flexDirection: 'column', minWidth: 0 }}>
                <Box sx={{ display: 'flex', flexWrap: 'wrap', alignItems: 'center', justifyContent: 'space-between', gap: 2, mb: 3, backgroundColor: '#ffffff', p: 2.5, borderRadius: '12px', border: '1px solid #eaedf2' }}>
                    <Box>
                        <Typography variant="h6" sx={{ fontWeight: 600, color: '#1d2327', fontSize: '16px', display: 'flex', alignItems: 'center', gap: 1.5 }}>
                            <span style={{ fontSize: '20px' }}>📦</span> Detailed Logs: {bucketValue?.form_name || 'Unknown Log'}
                        </Typography>
                    </Box>

                    <Box sx={{ display: 'flex', gap: 2, width: { xs: '100%', sm: 'auto' } }}>
                        <TextField
                            placeholder="Search fields..."
                            value={searchTerm}
                            onChange={(e) => setSearchTerm(e.target.value)}
                            InputProps={{ startAdornment: (<InputAdornment position="start"><SearchIcon sx={{ color: '#9ca3af', fontSize: '20px' }} /></InputAdornment>) }}
                            sx={{ '& .MuiOutlinedInput-root': { backgroundColor: '#ffffff', borderRadius: '8px', height: '40px' } }}
                        />
                    </Box>
                </Box>

                <TableContainer sx={{ borderRadius: '12px', border: '1px solid #eaedf2', backgroundColor: '#ffffff', overflowX: 'auto' }}>
                    <Table size="small">
                        <TableHead>
                            <TableRow>
                                {tableHeaders.map((header) => (
                                    <TableCell key={header} sx={{ fontWeight: 600, color: '#50575e', backgroundColor: '#f8fafc', py: 2, whiteSpace: 'nowrap' }}>
                                        {header.replace(/_/g, ' ')}
                                    </TableCell>
                                ))}
                            </TableRow>
                        </TableHead>
                        <TableBody>
                            {filteredRows.slice(page * rowsPerPage, page * rowsPerPage + rowsPerPage).map((row, idx) => (
                                <TableRow key={idx} sx={{ '&:hover': { backgroundColor: '#fcfcfe' } }}>
                                    {tableHeaders.map((header) => (
                                        <TableCell key={header} sx={{ fontSize: '13px', color: header === 'Data Source' ? '#333' : '#50575e', fontWeight: header === 'Data Source' ? 600 : 400, py: 2, wordBreak: 'break-word', minWidth: '120px' }}>
                                            {row[header]}
                                        </TableCell>
                                    ))}
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </TableContainer>

                <Box sx={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', mt: 3, backgroundColor: '#ffffff', p: 1.5, px: 3, borderRadius: '12px', border: '1px solid #eaedf2' }}>
                    <Box sx={{ display: 'flex', gap: 2 }}>
                        <Button variant="outlined" onClick={() => dispatch(setBucketRender("List"))} sx={{ px: 3, height: '40px', borderRadius: '8px', textTransform: 'none', fontWeight: 600, color: '#50575e', borderColor: '#eaedf2' }}>
                            Return to List
                        </Button>
                        <Button variant="contained" onClick={handleResync} startIcon={<SyncIcon />} sx={{ px: 3, height: '40px', borderRadius: '8px', textTransform: 'none', fontWeight: 600, backgroundColor: '#3858e9' }}>
                            Resync Log
                        </Button>
                    </Box>
                    <TablePagination
                        rowsPerPageOptions={[5, 10, 25, 50]}
                        component="div"
                        count={filteredRows.length}
                        rowsPerPage={rowsPerPage}
                        page={page}
                        onPageChange={handleChangePage}
                        onRowsPerPageChange={handleChangeRowsPerPage}
                        sx={{ border: 'none' }}
                    />
                </Box>
            </Box>

            {/* Dialogs */}
            <Dialog open={cusDialogOpen} onClose={handleDialogClose} TransitionComponent={Transition} maxWidth="md" fullWidth sx={{ '& .MuiDialog-paper': { borderRadius: '20px' } }}>
                <DialogTitle sx={{ fontWeight: 800, fontSize: '20px', p: 3 }}>
                    Add Custom Field
                    <IconButton onClick={(e) => handleDialogClose(e, "closeButtonClick")} sx={{ position: 'absolute', right: 16, top: 16, color: '#999' }}><CloseIcon /></IconButton>
                </DialogTitle>
                <DialogContent dividers sx={{ p: 0 }}><AddCustomFields /></DialogContent>
            </Dialog>
            <Snackbar open={snackOpen} autoHideDuration={4000} onClose={() => setSnackOpen(false)} anchorOrigin={{ vertical: "top", horizontal: "right" }}>
                <Alert onClose={() => setSnackOpen(false)} severity={snackSeverity} sx={{ width: "100%", borderRadius: '12px', fontWeight: 600 }}>{snackMessage}</Alert>
            </Snackbar>
        </Box>
    );
}
