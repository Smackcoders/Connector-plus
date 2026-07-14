import { Box, Typography, Table, TableBody, TableCell, TableHead, TableRow, IconButton, TextField, Button } from "@mui/material";
import DeleteIcon from '@mui/icons-material/Delete';

const groupData = [
    { id: 1, groupName: "Group 1" },
    { id: 2, groupName: "Group 2" },
    { id: 3, groupName: "Group 3" },
    { id: 4, groupName: "Group 4" },
    { id: 5, groupName: "Group 5" },
    { id: 6, groupName: "Group 6" },
    { id: 7, groupName: "Group 7" },
    { id: 8, groupName: "Group 7" },
    { id: 9, groupName: "Group 7" },
    { id: 10, groupName: "Group 7" },
    { id: 11, groupName: "Group 7" },
];

export default function GroupSetting() {
    return (
        <>
            <Typography variant="body1" sx={{ fontWeight: 'bold', backgroundColor: '#E0F7FA', padding: '8px' }}>
                Group Setting
            </Typography>
            <Box sx={{
                display: "flex",
                gap: "20px", // Space between cards
                width: "100%",
                padding: "20px",
            }}>
                <Box sx={{
                    flex: 1,
                    padding: "10px", // Reduced padding
                    height: "100%",
                    display: "flex",
                    flexDirection: "column",
                    border: '1px solid rgba(188, 188, 188, 0.3)', // Very mild border with slight opacity
                    borderRadius: '8px', // Optional: Add rounded corners
                    width: 'auto', // Adjust width if needed, or you can set a specific value
                }}>
                    <Box sx={{
                        height: '300px',
                        overflow: groupData.length > 5 ? 'auto' : 'hidden',
                        display: 'block', // To allow the table to scroll properly
                    }}>
                        <Table>
                            <TableHead>
                                <TableRow>
                                    <TableCell sx={{
                                        padding: '8px',
                                        backgroundColor: '#E0F7FA',
                                        fontWeight: 'bold',
                                        position: 'sticky',
                                        top: 0,
                                        zIndex: 1,
                                    }}>Group Name</TableCell>
                                    <TableCell sx={{
                                        backgroundColor: '#E0F7FA',
                                        fontWeight: 'bold',
                                        padding: '8px',
                                        position: 'sticky',
                                        top: 0,
                                        zIndex: 1,
                                    }}>Action</TableCell>
                                </TableRow>
                            </TableHead>
                            <TableBody>
                                {groupData.map((group) => (
                                    <TableRow key={group.id} sx={{ height: '48px' }}>
                                        <TableCell sx={{ padding: '8px' }}>{group.groupName}</TableCell>
                                        <TableCell sx={{ padding: '8px' }}>
                                            <IconButton>
                                                <DeleteIcon />
                                            </IconButton>
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </Box>
                </Box>

                <Box sx={{
                    flex: 1,
                    padding: "20px",
                    height: "100%",
                    display: "flex",
                    flexDirection: "column",
                    border: '1px solid rgba(188, 188, 188, 0.3)', // Mild gray border
                    borderRadius: '8px', // Rounded corners
                    boxSizing: 'border-box'
                }}>
                    <Typography variant="body1" sx={{ fontWeight: 'bold', backgroundColor: '#E0F7FA', }}>
                        Add Group
                    </Typography>
                    <Box sx={{ height: '240px' }}>
                        {/* Reduced text size for 'Enter Group Name' */}
                        <Typography sx={{ fontSize: '0.875rem', marginTop:'30px' }}>Enter Group Name</Typography>

                      
                        <TextField
                            fullWidth
                            sx={{
                                border: '1px solid rgba(188, 188, 188, 0.5)', 
                                borderRadius: '4px',
                                marginBottom: '10px', 
                            }}
                        />

                        {/* Button aligned to the right */}
                        <Box sx={{ display: "flex", justifyContent: "flex-end" }}>
                            <Button variant="contained">Add Group Name</Button>
                        </Box>
                    </Box>
                </Box>


            </Box>
        </>
    );
}
